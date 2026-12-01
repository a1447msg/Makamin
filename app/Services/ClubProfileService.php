<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Club;
use App\Models\ClubAssessment;
use App\Models\Cohort;
use App\Models\Instrument;
use App\Models\RoleCard;
use App\Models\RoleTrial;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

/**
 * تصنيف النادي في أربعة أجزاء منفصلة: (أ) بيانات تعريفية (ب) احتياج تشغيلي (ج) تغطية الأدوار (د) ملخص اهتمامات مجمع.
 * لا يصف النادي بأنه أفضل أو أضعف بسبب توزيع الأنماط، ولا يعرض أفرادًا.
 */
class ClubProfileService
{
    public const STATUS = ['planned' => 'قيد التأسيس', 'active' => 'نشط', 'paused' => 'متوقف مؤقتًا', 'archived' => 'مؤرشف'];

    public const MIN_GROUP = 5; // أقل عدد مشاركين لعرض ملخص الاهتمامات المجمع

    public function identity(Club $club): array
    {
        return [
            'name' => $club->name, 'region' => $club->region, 'district' => $club->district, 'city' => $club->city, 'age_group' => $club->age_group, 'target_group' => $club->target_group,
            'activity_field' => $club->activity_field, 'manager' => $club->manager?->name, 'status' => $club->status, 'status_label' => self::STATUS[$club->status] ?? $club->status,
            'cohorts' => Cohort::where('club_id', $club->id)->with('track:id,name')->get()->map(fn ($c) => ['name' => $c->name, 'track' => $c->track->name, 'status' => $c->status])->all(),
        ];
    }

    public function needs(Club $club): array
    {
        $a = ClubAssessment::where('club_id', $club->id)->latest('assessed_on')->latest('id')->first();
        if (! $a) {
            return ['assessed' => false, 'message' => 'لم تُملأ استبانة احتياجات النادي بعد.'];
        }

        return ['assessed' => true, 'on' => $a->assessed_on->toDateString(), 'status' => $a->status, 'review_note' => $a->review_note, 'axes' => $a->result,
            'priorities' => collect($a->result)->filter(fn ($x) => $x['score'] > 0)->sortByDesc('score')->pluck('label')->values()->all(),
            'note' => 'احتياج كما أجاب عنه المسؤول؛ قد توجد أكثر من أولوية، ولا يُحكم آليًا بنوع القائد المطلوب.'];
    }

    public function coverage(Club $club): array
    {
        $cards = RoleCard::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->orderBy('position')->get();
        $trials = RoleTrial::with('user:id,name')->where('club_id', $club->id)->whereIn('status', ['in_progress', 'completed', 'consent_pending'])->get();
        $load = $trials->whereIn('status', ['in_progress'])->groupBy('user_id')->filter(fn ($g) => $g->count() >= 3)->map(fn ($g) => $g->first()->user->name)->values()->all();
        $rows = $cards->map(function ($c) use ($trials) {
            $t = $trials->where('role_card_id', $c->id);

            return ['id' => $c->id, 'name' => $c->name, 'skills' => $c->skills, 'holders' => $t->whereIn('status', ['in_progress', 'completed'])->map(fn ($x) => $x->user->name)->values()->all(), 'pending' => $t->where('status', 'consent_pending')->count(), 'covered' => $t->whereIn('status', ['in_progress', 'completed'])->isNotEmpty()];
        });

        return ['rows' => $rows->all(), 'gaps' => $rows->where('covered', false)->pluck('name')->values()->all(), 'overloaded' => $load,
            'covered' => $rows->where('covered', true)->count(), 'total' => $rows->count()];
    }

    public function interests(Club $club): array
    {
        $inst = Instrument::where('key', 'makamin-interests')->first();
        if (! $inst?->current_version_id) {
            return ['available' => false, 'message' => 'الأداة غير متاحة.'];
        }
        $userIds = Registration::where('club_id', $club->id)->pluck('user_id')->unique();
        $latest = Attempt::whereIn('user_id', $userIds)->where('instrument_version_id', $inst->current_version_id)->where('status', 'submitted')->orderByDesc('submitted_at')->get()->unique('user_id');
        if ($latest->count() < self::MIN_GROUP) {
            return ['available' => false, 'count' => $latest->count(), 'message' => 'الملخص المجمع لا يظهر قبل '.self::MIN_GROUP.' مشاركين على الأقل حمايةً لخصوصية الأفراد.'];
        }
        $dims = collect($inst->currentVersion->dimensions)->pluck('label', 'key');
        $means = [];
        foreach ($dims as $k => $label) {
            $means[] = ['key' => $k, 'label' => $label, 'mean' => round($latest->avg(fn ($a) => $a->result['means'][$k] ?? null), 2)];
        }

        return ['available' => true, 'count' => $latest->count(), 'means' => $means, 'note' => 'ملخص وصفي مجمع لاستجابات المشاركين. لا يُستخدم للحكم على النادي ولا يعرض أفرادًا.'];
    }

    public function sections(Club $club): array
    {
        return ['identity' => $this->identity($club), 'needs' => $this->needs($club), 'coverage' => $this->coverage($club), 'interests' => $this->interests($club)];
    }
}
