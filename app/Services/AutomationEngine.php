<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\CertificateTemplate;
use App\Models\Registration;
use App\Models\RoleTrialFollowup;
use App\Models\User;

/**
 * قواعد: حدث + شروط + إجراء + مهلة + نطاق + حد تكرار + سجل.
 * قائمة الإجراءات بيضاء ومحدودة: لا تعين مديرًا ولا تغير نتيجة رسمية.
 * منع التكرار: unique(rule_id, subject_key).
 */
class AutomationEngine
{
    public const EVENTS = ['registration.accepted', 'requirement.completed', 'task.submitted', 'task.overdue', 'journey.completed', 'role_trial.started', 'followup.due'];

    public const ACTIONS = ['notify', 'issue_certificate', 'open_followup'];

    public function dispatch(string $event, ?User $subject, array $ctx = []): int
    {
        if (! $subject) {
            return 0;
        }
        $ran = 0;
        $rules = AutomationRule::where('enabled', true)->where('event', $event)
            ->where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $ctx['club_id'] ?? 0))->get();
        foreach ($rules as $rule) {
            if (! $this->matches($rule->conditions ?? [], $ctx)) {
                continue;
            }
            $key = $event.':'.$subject->id.':'.($ctx['ref_id'] ?? ($ctx['registration_id'] ?? 0));
            if (AutomationRun::where('rule_id', $rule->id)->where('subject_key', $key)->exists()) {
                continue; // لا تكرار
            }
            if ($rule->delay_minutes > 0) {
                AutomationRun::create(['rule_id' => $rule->id, 'subject_key' => $key, 'status' => 'scheduled', 'ran_at' => now()->addMinutes($rule->delay_minutes), 'log' => json_encode(['user_id' => $subject->id, 'ctx' => $ctx], JSON_UNESCAPED_UNICODE)]);
                continue;
            }
            $this->run($rule, $subject, $ctx, $key) && $ran++;
        }

        return $ran;
    }

    /** ينفذ المهام المؤجلة المستحقة. يُستدعى من الجدولة. */
    public function tick(): array
    {
        $done = 0;
        foreach (AutomationRun::where('status', 'scheduled')->where('ran_at', '<=', now())->get() as $run) {
            $payload = json_decode($run->log ?? '{}', true);
            $user = User::find($payload['user_id'] ?? 0);
            $rule = AutomationRule::find($run->rule_id);
            if ($user && $rule && $rule->enabled) {
                $run->delete();
                $this->run($rule, $user, $payload['ctx'] ?? [], $run->subject_key) && $done++;
            } else {
                $run->update(['status' => 'skipped', 'log' => 'القاعدة معطلة أو المستخدم غير موجود']);
            }
        }
        // تذكير بمتابعات 30/60/90 المستحقة
        foreach (RoleTrialFollowup::whereNull('completed_at')->whereDate('due_on', '<=', now()->toDateString())->with('trial')->get() as $f) {
            $this->dispatch('followup.due', $f->trial->user, ['club_id' => $f->trial->club_id, 'ref_id' => $f->id, 'registration_id' => $f->trial->registration_id, 'day' => $f->day]);
        }
        // تأخر المراحل
        foreach (Registration::whereIn('status', ['accepted', 'in_progress', 'needs_completion'])->with('trackVersion', 'user')->get() as $reg) {
            $p = app(TrackEngine::class)->progress($reg);
            foreach ($p['stages'] as $s) {
                if ($s['unlocked'] && ! $s['complete'] && $s['due_on'] && $s['due_on'] < now()->toDateString()) {
                    $this->dispatch('task.overdue', $reg->user, ['club_id' => $reg->club_id, 'ref_id' => $s['id'], 'registration_id' => $reg->id]);
                }
            }
        }
        cache()->put('makamin.scheduler.last_tick', now()->toIso8601String(), 86400 * 3);

        return ['executed' => $done];
    }

    private function matches(array $cond, array $ctx): bool
    {
        foreach ($cond as $k => $expected) {
            $actual = $ctx[$k] ?? null;
            if (is_array($expected) ? ! in_array($actual, $expected, false) : (string) $actual !== (string) $expected) {
                return false;
            }
        }

        return true;
    }

    private function run(AutomationRule $rule, User $user, array $ctx, string $key): bool
    {
        if (! in_array($rule->action, self::ACTIONS, true)) {
            AutomationRun::create(['rule_id' => $rule->id, 'subject_key' => $key, 'status' => 'failed', 'log' => 'إجراء غير مسموح', 'ran_at' => now()]);

            return false;
        }
        $status = 'done';
        $log = null;
        try {
            $p = $rule->params ?? [];
            switch ($rule->action) {
                case 'notify':
                    // لا تضع نتائج خاصة في العنوان أو النص
                    AppNotification::create(['user_id' => $user->id, 'title' => $p['title'] ?? 'تحديث في رحلتك', 'body' => $p['body'] ?? 'لديك إجراء جديد في منصة مكامن.', 'url' => $p['url'] ?? route('journey')]);
                    break;
                case 'issue_certificate':
                    $tpl = CertificateTemplate::where('key', $p['template_key'] ?? '')->first();
                    $reg = isset($ctx['registration_id']) ? Registration::find($ctx['registration_id']) : null;
                    if (! $tpl) {
                        throw new \RuntimeException('قالب غير موجود');
                    }
                    app(CertificateService::class)->issue($user, $tpl, $reg);
                    break;
                case 'open_followup':
                    foreach ([30, 60, 90] as $d) {
                        if (isset($ctx['role_trial_id'])) {
                            RoleTrialFollowup::firstOrCreate(['role_trial_id' => $ctx['role_trial_id'], 'day' => $d], ['due_on' => now()->addDays($d)->toDateString()]);
                        }
                    }
                    break;
            }
        } catch (\Throwable $e) {
            $status = 'skipped';
            $log = mb_substr($e->getMessage(), 0, 250);
        }
        AutomationRun::create(['rule_id' => $rule->id, 'subject_key' => $key, 'status' => $status, 'log' => $log, 'ran_at' => now()]);

        return $status === 'done';
    }
}
