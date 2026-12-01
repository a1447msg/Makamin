<?php

namespace App\Services;

use App\Models\EvidenceItem;
use App\Models\Observation;
use App\Models\Registration;
use App\Models\RoleCard;
use App\Models\TaskSubmission;
use App\Models\User;

/**
 * ملف الترشيح: عوامل وشواهد وحالة وصفية. لا نسبة توافق رقمية ولا أوزان.
 * القرار النهائي بشري؛ لا يعين AI قائدًا ولا يصدر رفضًا نهائيًا.
 */
class RoleReadiness
{
    public const OK = 'مناسب للتجربة';
    public const NEED_EVIDENCE = 'يحتاج دليلًا إضافيًا';
    public const INCOMPLETE = 'متطلبات الدور غير مكتملة';

    public function __construct(private TrackEngine $tracks)
    {
    }

    public function evaluate(User $user, RoleCard $card, ?Registration $reg, array $declared = []): array
    {
        $supporting = EvidenceItem::where('user_id', $user->id)->where('stance', '!=', 'contradicts')->get();
        $contradicting = EvidenceItem::where('user_id', $user->id)->where('stance', 'contradicts')->get();
        $kinds = $supporting->pluck('type')->unique()->values()->all();
        $obs = Observation::where('subject_id', $user->id)->count();
        $tasks = TaskSubmission::with('task')->where('user_id', $user->id)->where('status', 'accepted')->get();
        $progress = $reg ? $this->tracks->progress($reg) : null;
        $incomplete = $progress ? collect($progress['stages'])->flatMap(fn ($s) => $s['requirements'])->where('required', true)->where('done', false)->where('exempt', false)->pluck('title')->values()->all() : ['لا يوجد تسجيل نشط'];

        $factors = [
            'result_source_known' => \App\Models\ImportedResult::where('user_id', $user->id)->exists() || \App\Models\Attempt::where('user_id', $user->id)->where('status', 'submitted')->exists(),
            'supporting_evidence' => $supporting->count(),
            'evidence_kinds' => $kinds,
            'observations' => $obs,
            'proven_tasks' => $tasks->pluck('task.title')->all(),
            'contradicting_evidence' => $contradicting->map(fn ($e) => ['title' => $e->title, 'body' => $e->body])->all(),
            'wish' => $declared['wish'] ?? null,
            'availability' => $declared['availability'] ?? ($reg->data['availability'] ?? null),
            'incomplete_requirements' => $incomplete,
            'required_skills' => $card->skills,
        ];
        $reasons = [];
        if ($incomplete) {
            $label = self::INCOMPLETE;
            $reasons[] = 'متطلبات غير مكتملة: '.implode('، ', $incomplete);
        } elseif ($supporting->count() < 2 || count($kinds) < 2 || $obs < 1 || $contradicting->isNotEmpty()) {
            $label = self::NEED_EVIDENCE;
            if ($supporting->count() < 2 || count($kinds) < 2) {
                $reasons[] = 'الأدلة المؤيدة قليلة أو من مصدر واحد.';
            }
            if ($obs < 1) {
                $reasons[] = 'لا توجد ملاحظة موثقة.';
            }
            if ($contradicting->isNotEmpty()) {
                $reasons[] = 'توجد أدلة مخالفة تحتاج مراجعة قبل القرار.';
            }
        } else {
            $label = self::OK;
            $reasons[] = 'تعددت الأدلة المؤيدة ولا توجد أدلة مخالفة مفتوحة، والمتطلبات مكتملة.';
        }

        return ['label' => $label, 'reasons' => $reasons, 'factors' => $factors,
            'note' => 'حالة وصفية للمراجعة وليست نسبة توافق. القرار النهائي بشري.'];
    }
}
