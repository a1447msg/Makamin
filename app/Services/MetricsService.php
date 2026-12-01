<?php

namespace App\Services;

use App\Models\EvidenceItem;
use App\Models\ImportedResult;
use App\Models\Observation;
use App\Models\Registration;
use App\Models\RoleCard;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Models\TaskSubmission;
use Illuminate\Support\Carbon;

/** كل نسبة لها بسط ومقام وفترة ونسخة مسار. لا «دقة مقياس» ولا إثبات علمي من الرضا. */
class MetricsService
{
    private function pct(int $n, int $d): ?float
    {
        return $d > 0 ? round($n / $d * 100, 1) : null;
    }

    public function compute(?int $clubId = null, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->subDays(90);
        $to ??= now();
        $period = $from->toDateString().' → '.$to->toDateString();
        $regs = fn () => Registration::query()->when($clubId, fn ($q) => $q->where('club_id', $clubId))->whereBetween('created_at', [$from, $to]);
        $m = [];

        $started = $regs()->count();
        $submitted = $regs()->whereNotNull('submitted_at')->count();
        $m[] = $this->row('registration_completion', 'إتمام التسجيل من الذين بدؤوه', $submitted, $started, $period, 'كل النسخ');

        $qualified = $regs()->whereIn('status', ['accepted', 'in_progress', 'needs_completion', 'awaiting_mentor', 'completed', 'role_trial', 'followup_done'])->count();
        $completed = $regs()->whereIn('status', ['completed', 'role_trial', 'followup_done'])->count();
        $m[] = $this->row('journey_completion', 'إتمام الرحلة من الملتحقين المؤهلين في الدفعة نفسها', $completed, $qualified, $period, 'حسب الدفعة والنسخة');

        $userIds = $regs()->whereIn('status', ['accepted', 'in_progress', 'needs_completion', 'awaiting_mentor', 'completed', 'role_trial', 'followup_done'])->pluck('user_id');
        $withEvidence = $userIds->filter(fn ($id) => EvidenceItem::where('user_id', $id)->count() >= 2 && Observation::where('subject_id', $id)->count() >= 1)->count();
        $m[] = $this->row('discovery_evidence', 'استكمال أدلة الاكتشاف (دليلان على الأقل وملاحظة)', $withEvidence, $userIds->count(), $period, 'كل النسخ');

        $due = $regs()->whereIn('status', ['completed', 'role_trial', 'followup_done'])->where('completed_at', '<=', now()->subDays(30))->get();
        $activated = $due->filter(fn ($r) => RoleTrial::where('user_id', $r->user_id)->whereBetween('created_at', [$r->completed_at, $r->completed_at->copy()->addDays(30)])->whereIn('status', ['in_progress', 'completed'])->exists())->count();
        $m[] = $this->row('role_activation_30d', 'تفعيل دور خلال 30 يومًا من الإتمام', $activated, $due->count(), $period, 'كل النسخ');

        $fu = RoleTrialFollowup::whereNotNull('completed_at')->whereNotNull('criteria_met')->get();
        $m[] = $this->row('trial_success', 'نجاح التجارب بحسب معيار المهمة', $fu->where('criteria_met', true)->count(), $fu->count(), $period, 'حسب بطاقة الدور');

        $sat = RoleTrialFollowup::whereNotNull('satisfaction')->pluck('satisfaction');
        $m[] = ['key' => 'satisfaction', 'label' => 'الرضا (متوسط من 5) مع عدد المستجيبين — لا يُعد إثباتًا لصدق الأداة علميًا',
            'numerator' => null, 'denominator' => $sat->count(), 'respondents' => $sat->count(), 'average' => $sat->count() ? round($sat->avg(), 2) : null, 'percent' => null, 'period' => $period, 'track_version' => 'كل النسخ'];

        $hours = TaskSubmission::whereNotNull('reviewed_at')->get()->map(fn ($t) => $t->created_at->diffInHours($t->reviewed_at))
            ->merge(ImportedResult::whereNotNull('reviewed_at')->get()->map(fn ($t) => $t->created_at->diffInHours($t->reviewed_at)));
        $pendingOld = TaskSubmission::where('status', 'submitted')->where('created_at', '<', now()->subDays(7))->count()
            + ImportedResult::where('review_status', 'submitted_by_user')->where('created_at', '<', now()->subDays(7))->count();
        $m[] = ['key' => 'review_time', 'label' => 'زمن المراجعة (ساعات) والاختناقات (أكثر من 7 أيام بلا مراجعة)',
            'numerator' => $pendingOld, 'denominator' => $hours->count() + $pendingOld, 'average_hours' => $hours->count() ? round($hours->avg(), 1) : null, 'percent' => null, 'period' => $period, 'track_version' => '—'];

        $cards = RoleCard::query()->when($clubId, fn ($q) => $q->where(fn ($w) => $w->whereNull('club_id')->orWhere('club_id', $clubId)))->get();
        $covered = $cards->filter(fn ($c) => RoleTrial::where('role_card_id', $c->id)->whereIn('status', ['in_progress', 'completed'])->when($clubId, fn ($q) => $q->where('club_id', $clubId))->exists());
        $row = $this->row('role_coverage', 'تغطية الأدوار المطلوبة (أدوار لها تجربة جارية أو مكتملة)', $covered->count(), $cards->count(), $period, '—');
        $row['uncovered'] = $cards->diff($covered)->pluck('name')->values()->all();
        $m[] = $row;

        return $m;
    }

    private function row(string $key, string $label, int $n, int $d, string $period, string $version): array
    {
        return ['key' => $key, 'label' => $label, 'numerator' => $n, 'denominator' => $d, 'percent' => $this->pct($n, $d), 'period' => $period, 'track_version' => $version];
    }
}
