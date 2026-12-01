<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;

final class Audit
{
    /** يسجل تعديل الصلاحيات والأدوات والمراجعات والتكليفات والشهادات والتقارير الخاصة. لا يسجل أسرارًا أو إجابات. */
    public static function log(?User $actor, string $action, ?object $subject = null, array $meta = [], ?int $clubId = null): void
    {
        AuditLog::create([
            'actor_id' => $actor?->id,
            'club_id' => $clubId,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject->id ?? null,
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
