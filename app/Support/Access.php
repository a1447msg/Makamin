<?php

namespace App\Support;

use App\Models\MentorAssignment;
use App\Models\Membership;
use App\Models\Registration;
use App\Models\User;

/**
 * مركز قرارات الصلاحيات على الخادم. كل متحكم وبحث وتصدير وملف يمر من هنا.
 * إخفاء الأزرار في الواجهة لا يُعتد به.
 */
final class Access
{
    /** @var array<int, \Illuminate\Support\Collection> */
    private static array $cache = [];

    public static function flush(): void
    {
        self::$cache = [];
    }

    public static function memberships(User $user)
    {
        return self::$cache[$user->id] ??= Membership::where('user_id', $user->id)->where('status', 'active')->get();
    }

    public static function hasGlobal(User $user, string|array $roles): bool
    {
        $roles = (array) $roles;

        return self::memberships($user)->contains(fn ($m) => $m->club_id === null && in_array($m->role, $roles, true));
    }

    public static function isAdmin(User $user): bool
    {
        return self::hasGlobal($user, Role::PLATFORM_ADMIN);
    }

    public static function clubRole(User $user, int $clubId, string|array $roles): bool
    {
        $roles = (array) $roles;

        return self::memberships($user)->contains(fn ($m) => (int) $m->club_id === $clubId && in_array($m->role, $roles, true));
    }

    /** أي عضوية بهذا الدور (عامة أو داخل نادٍ). */
    public static function hasRole(User $user, string|array $roles): bool
    {
        $roles = (array) $roles;

        return self::memberships($user)->contains(fn ($m) => in_array($m->role, $roles, true));
    }

    /** @return int[] */
    public static function clubIds(User $user, string|array $roles): array
    {
        $roles = (array) $roles;

        return self::memberships($user)
            ->filter(fn ($m) => $m->club_id !== null && in_array($m->role, $roles, true))
            ->pluck('club_id')->map(fn ($v) => (int) $v)->unique()->values()->all();
    }

    public static function manages(User $user, ?int $clubId): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }

        return $clubId !== null && self::clubRole($user, $clubId, Role::CLUB_MANAGER);
    }

    public static function staffOfClub(User $user, ?int $clubId): bool
    {
        return self::manages($user, $clubId)
            || ($clubId !== null && self::clubRole($user, $clubId, [Role::PRACTITIONER, Role::EVALUATOR]));
    }

    public static function isMentorOf(User $user, Registration|int $registration): bool
    {
        $id = $registration instanceof Registration ? $registration->id : $registration;

        return MentorAssignment::where('registration_id', $id)->where('mentor_id', $user->id)->exists();
    }

    /**
     * الملخص المصرح به: يراه صاحب الملف، ومدير ناديه، والمرشد المسند، ومسؤول المنهجية.
     */
    public static function canViewSummary(User $viewer, User $subject): bool
    {
        if ($viewer->id === $subject->id || self::hasGlobal($viewer, Role::METHODOLOGY) || self::isAdmin($viewer)) {
            return true;
        }
        $subjectClubs = Registration::where('user_id', $subject->id)->pluck('club_id')->all();
        foreach ($subjectClubs as $cid) {
            if (self::manages($viewer, (int) $cid)) {
                return true;
            }
        }

        return Registration::where('user_id', $subject->id)->get()->contains(fn ($r) => self::isMentorOf($viewer, $r));
    }

    /**
     * الإجابات الخام والملاحظات الخاصة: صاحب الملف، أو مرشد مسند إليه حالته فقط.
     * لا يراها مدير النادي ولا مدير المنصة تلقائيًا.
     */
    public static function canViewRaw(User $viewer, User $subject): bool
    {
        if ($viewer->id === $subject->id) {
            return true;
        }

        return Registration::where('user_id', $subject->id)->get()->contains(fn ($r) => self::isMentorOf($viewer, $r));
    }

    public static function canReviewRegistration(User $viewer, Registration $reg): bool
    {
        return self::manages($viewer, (int) $reg->club_id) || self::isMentorOf($viewer, $reg);
    }

    /** النادي الحالي للمستخدم (للمستفيدين والمديرين ذوي نادٍ واحد أو أكثر). */
    public static function currentClubId(User $user): ?int
    {
        $sessionClub = session('club_id');
        $ids = self::clubIds($user, Role::all());
        if ($sessionClub && (in_array((int) $sessionClub, $ids, true) || self::isAdmin($user))) {
            return (int) $sessionClub;
        }

        return $ids[0] ?? null;
    }
}
