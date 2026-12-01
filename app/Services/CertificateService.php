<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\RoleTrial;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Support\Audit;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * الشهادة تثبت الإنجاز المحدد فقط؛ لا تمنح اعتماد ممارس خارجيًا ولا تعني تعيينًا إداريًا.
 */
class CertificateService
{
    public const DISCLAIMER = 'تثبت هذه الشهادة الإنجاز المذكور فقط، ولا تمنح اعتماد ممارس من أي جهة خارجية، ولا تعني تعيينًا إداريًا.';

    /** @return string[] الشروط غير المتحققة (فارغ = مستوفية) */
    public function unmet(User $user, CertificateTemplate $tpl, ?Registration $reg): array
    {
        $c = $tpl->conditions ?? [];
        $missing = [];
        if (! empty($c['registration_completed']) && (! $reg || ! in_array($reg->status, ['completed', 'role_trial', 'followup_done'], true))) {
            $missing[] = 'لم تكتمل الرحلة بعد.';
        }
        foreach ((array) ($c['quiz_passed'] ?? []) as $quizKey) {
            $ok = QuizAttempt::where('user_id', $user->id)->where('passed', true)
                ->whereHas('quiz', fn ($q) => $q->where('key', $quizKey))->exists();
            $ok || $missing[] = "لم يتحقق النجاح في الاختبار «{$quizKey}».";
        }
        foreach ((array) ($c['task_accepted'] ?? []) as $taskKey) {
            $ok = TaskSubmission::where('user_id', $user->id)->where('status', 'accepted')
                ->whereHas('task', fn ($q) => $q->where('key', $taskKey))->exists();
            $ok || $missing[] = "لم تُقبل المهمة «{$taskKey}» بعد.";
        }
        if (! empty($c['role_trial_completed'])) {
            $ok = RoleTrial::where('user_id', $user->id)->where('status', 'completed')->exists();
            $ok || $missing[] = 'لم تكتمل تجربة الدور.';
        }

        return $missing;
    }

    public function issue(User $user, CertificateTemplate $tpl, ?Registration $reg, ?User $by = null): Certificate
    {
        abort_unless($tpl->active, 422, 'قالب الشهادة غير مفعّل.');
        $missing = $this->unmet($user, $tpl, $reg);
        if ($missing) {
            throw new \DomainException('لا يمكن إصدار الشهادة: '.implode(' ', $missing));
        }
        $issueKey = "u{$user->id}:t{$tpl->id}:r".($reg?->id ?? 0);
        if ($existing = Certificate::where('issue_key', $issueKey)->first()) {
            return $existing; // طلب مكرر: لا إصدار ثانٍ
        }
        $name = $user->certificate_name ?: $user->name;
        try {
            $cert = DB::transaction(fn () => Certificate::create([
                'code' => $this->newCode(), 'user_id' => $user->id, 'registration_id' => $reg?->id, 'template_id' => $tpl->id,
                'display_name' => $name, 'issue_key' => $issueKey, 'status' => 'valid', 'issued_at' => now(),
                'snapshot' => [
                    'template_key' => $tpl->key, 'template_version' => $tpl->version, 'title' => $tpl->title, 'body_text' => $tpl->body_text,
                    'issuer_name' => $tpl->issuer_name, 'signatories' => $tpl->signatories ?? [], 'name' => $name, 'disclaimer' => self::DISCLAIMER,
                ],
            ]));
        } catch (UniqueConstraintViolationException) {
            return Certificate::where('issue_key', $issueKey)->firstOrFail();
        }
        Audit::log($by ?? $user, 'certificate.issue', $cert, ['template' => $tpl->key]);

        return $cert;
    }

    public function revoke(Certificate $c, string $reason, User $by): void
    {
        abort_if(blank($reason), 422, 'سبب السحب مطلوب.');
        $c->update(['status' => 'revoked', 'revoked_at' => now(), 'revoke_reason' => $reason]);
        Audit::log($by, 'certificate.revoke', $c, ['reason' => $reason]);
    }

    /** تصحيح الاسم بإعادة إصدار موثقة: تُسحب القديمة وتُصدر جديدة تشير إليها. */
    public function reissueWithName(Certificate $old, string $newName, User $by): Certificate
    {
        abort_if(blank($newName), 422, 'الاسم مطلوب.');

        return DB::transaction(function () use ($old, $newName, $by) {
            $this->revoke($old, 'تصحيح الاسم', $by);
            $snap = $old->snapshot;
            $snap['name'] = $newName;
            $new = Certificate::create([
                'code' => $this->newCode(), 'user_id' => $old->user_id, 'registration_id' => $old->registration_id, 'template_id' => $old->template_id,
                'display_name' => $newName, 'issue_key' => $old->issue_key.':reissue'.($old->id), 'status' => 'valid',
                'issued_at' => now(), 'snapshot' => $snap, 'supersedes_id' => $old->id, 'full_name_public' => $old->full_name_public,
            ]);
            Audit::log($by, 'certificate.reissue', $new, ['supersedes' => $old->id]);

            return $new;
        });
    }

    /** رقم فريد يصعب تخمينه (≈ 80 بتًا). */
    public function newCode(): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        do {
            $bytes = random_bytes(16);
            $s = '';
            for ($i = 0; $i < 16; $i++) {
                $s .= $alphabet[ord($bytes[$i]) % 32];
            }
            $code = 'MK-'.implode('-', str_split($s, 4));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }

    /** بيانات صفحة التحقق العامة المحدودة: لا إجابات ولا نمط قوة ولا تقرير. */
    public function publicView(Certificate $c): array
    {
        $parts = preg_split('/\s+/u', trim($c->display_name));
        $short = $c->full_name_public || count($parts) < 2
            ? $c->display_name
            : $parts[0].' '.mb_substr(end($parts), 0, 1).'.';

        return [
            'valid' => $c->status === 'valid',
            'status_label' => $c->status === 'valid' ? 'صالحة' : 'ملغاة',
            'name' => $short,
            'title' => $c->snapshot['title'] ?? '',
            'issuer' => $c->snapshot['issuer_name'] ?? '',
            'issued_at' => $c->issued_at->timezone(config('makamin.display_timezone'))->toDateString(),
            'code' => $c->code,
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    public function qrSvg(string $url): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG, 'eccLevel' => EccLevel::M, 'addQuietzone' => true,
            'outputBase64' => false, 'svgViewBoxSize' => 200, 'drawLightModules' => false,
        ]);

        return (new QRCode($options))->render($url);
    }
}
