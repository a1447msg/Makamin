<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\PointLedger;
use App\Models\User;
use App\Models\UserBadge;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * نقاط المسابقة: سجل مستقل، لا يغير نتيجة المقياس ولا يمنح أولوية تعيين.
 * منع التكرار بمفتاح idempotency فريد.
 */
class PointService
{
    public function award(User $user, int $points, string $reason, string $key, ?int $competitionId = null): PointLedger
    {
        try {
            return PointLedger::firstOrCreate(['idempotency_key' => $key], ['user_id' => $user->id, 'competition_id' => $competitionId, 'points' => $points, 'reason' => $reason]);
        } catch (UniqueConstraintViolationException) {
            return PointLedger::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function badge(User $user, Badge $badge, string $basis, ?User $by = null): UserBadge
    {
        $ub = UserBadge::firstOrCreate(['user_id' => $user->id, 'badge_id' => $badge->id], ['basis' => $basis, 'awarded_by' => $by?->id]);
        Audit::log($by, 'badge.award', $ub, ['badge' => $badge->key]);

        return $ub;
    }

    /** لوحة الترتيب: للمشاركين الموافقين فقط، لا قاصرين، ولا شيء من المقياس أو الملاحظات. */
    public function leaderboard(int $competitionId, string $tiebreak = 'earliest', int $limit = 20): array
    {
        $rows = PointLedger::selectRaw('user_id, sum(points) as total, min(created_at) as first_at')->where('competition_id', $competitionId)->groupBy('user_id')->get();
        $users = User::whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');
        $consented = \App\Models\Consent::where('type', 'leaderboard')->where('granted', true)->whereNull('revoked_at')->pluck('user_id')->flip();
        $rows = $rows->filter(fn ($r) => isset($consented[$r->user_id]) && ($users[$r->user_id]->age_group ?? null) !== 'minor')
            ->sort(fn ($a, $b) => [$b->total, $a->first_at] <=> [$a->total, $b->first_at])->values();
        $out = [];
        $rank = 0;
        $prev = null;
        foreach ($rows as $i => $r) {
            $rank = ($tiebreak === 'shared' && $prev !== null && $prev == $r->total) ? $rank : $i + 1;
            $prev = $r->total;
            $out[] = ['rank' => $rank, 'name' => $users[$r->user_id]->name, 'points' => (int) $r->total];
        }

        return array_slice($out, 0, $limit);
    }
}
