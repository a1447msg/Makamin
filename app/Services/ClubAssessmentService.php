<?php

namespace App\Services;

use App\Models\Club;
use App\Models\ClubAction;
use App\Models\ClubAssessment;
use App\Models\Instrument;
use App\Models\User;
use App\Support\Audit;

/** استبانة احتياجات النادي: تصف الاحتياج كما أجاب المسؤول ولا تقيس ذكاء النادي ولا قيمة أعضائه. */
class ClubAssessmentService
{
    public const AXES = ['establishment' => 'التأسيس والاستقطاب', 'organization' => 'التنظيم والمتابعة', 'communication' => 'التواصل وتماسك الفريق', 'planning' => 'التخطيط وتصميم البرامج'];

    public function __construct(private InstrumentScorer $scorer)
    {
    }

    public function version()
    {
        return Instrument::where('key', 'makamin-club-needs')->firstOrFail()->currentVersion()->with('items')->firstOrFail();
    }

    public function submit(User $by, Club $club, array $answers, array $notes, string $date): ClubAssessment
    {
        $v = $this->version();
        foreach ($v->items as $item) {
            $a = $answers[$item->id] ?? null;
            if ($a === null || $a === '' || ! in_array((int) $a, [0, 1, 2], true)) {
                throw new \InvalidArgumentException('أجب عن جميع البنود الثمانية (0 أو 1 أو 2).');
            }
        }
        $answers = collect($answers)->map(fn ($x) => (string) (int) $x)->all();
        $res = $this->scorer->score($v, $answers);
        $axes = [];
        foreach (self::AXES as $k => $label) {
            $sum = (int) ($res['scores'][$k] ?? 0);
            $note = trim(strip_tags((string) ($notes[$k] ?? '')));
            if ($sum > 0 && mb_strlen($note) < 10) {
                throw new \InvalidArgumentException("اكتب وصفًا للشواهد في محور «{$label}» (10 أحرف على الأقل) لأنه يحمل احتياجًا.");
            }
            $axes[$k] = ['label' => $label, 'score' => $sum, 'max' => (int) ($res['max_possible'][$k] ?? 4), 'evidence' => $note];
        }
        $a = ClubAssessment::create(['club_id' => $club->id, 'assessed_by' => $by->id, 'instrument_version_id' => $v->id, 'assessed_on' => $date,
            'answers' => $answers, 'evidence_notes' => collect($notes)->map(fn ($n) => strip_tags((string) $n))->all(), 'result' => $axes, 'status' => 'submitted']);
        Audit::log($by, 'club_assessment.submit', $a, [], $club->id);

        return $a;
    }

    /** أولويات وصفية: كل محور له احتياج، وقد توجد أكثر من أولوية. */
    public function priorities(ClubAssessment $a): array
    {
        return collect($a->result)->filter(fn ($x) => $x['score'] > 0)->sortByDesc('score')->map(fn ($x, $k) => ['axis' => $k] + $x)->values()->all();
    }

    public function review(ClubAssessment $a, User $by, string $note): void
    {
        $a->update(['status' => 'reviewed', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => strip_tags($note)]);
        Audit::log($by, 'club_assessment.review', $a, [], $a->club_id);
    }

    public function createAction(ClubAssessment $a, string $axis, string $title, ?int $ownerId, ?string $dueOn): ClubAction
    {
        abort_unless(isset(self::AXES[$axis]), 422);

        return ClubAction::create(['club_id' => $a->club_id, 'assessment_id' => $a->id, 'axis' => $axis, 'title' => strip_tags($title), 'owner_id' => $ownerId, 'due_on' => $dueOn, 'status' => 'open']);
    }
}
