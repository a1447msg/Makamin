<?php

namespace App\Services;

use App\Models\PrivateFile;
use Illuminate\Support\Arr;

/**
 * محرك نماذج التسجيل. المخطط:
 * { sections: [ { key, title, fields: [ { key, type, label, required, options[], min, max, help, show_if } ] } ] }
 * show_if: { field, equals|in } | { context: age_group|track|club, equals|in }
 * كل التحقق يجري على الخادم؛ المتصفح للعرض فقط.
 */
class FormEngine
{
    public const TYPES = ['text', 'textarea', 'email', 'phone', 'number', 'select', 'radio', 'checkbox_multi', 'file', 'consent', 'date'];

    public const CONSENT_TYPES = ['participation', 'certificate_publish', 'story_publish', 'ai_processing', 'data_use', 'leaderboard'];

    /** @return string[] أخطاء المخطط (فارغ = سليم) */
    public function validateSchema(array $schema): array
    {
        $errors = [];
        $keys = [];
        $deps = [];
        foreach ($schema['sections'] ?? [] as $si => $section) {
            if (blank($section['title'] ?? null)) {
                $errors[] = "القسم رقم ".($si + 1)." بلا عنوان.";
            }
            foreach ($section['fields'] ?? [] as $f) {
                $k = $f['key'] ?? '';
                if (! preg_match('/^[a-z][a-z0-9_]{1,40}$/', $k)) {
                    $errors[] = "مفتاح الحقل «{$k}» غير صالح (أحرف لاتينية صغيرة وأرقام وشرطة سفلية).";
                    continue;
                }
                if (isset($keys[$k])) {
                    $errors[] = "المفتاح «{$k}» مكرر.";
                }
                $keys[$k] = $f;
                if (! in_array($f['type'] ?? '', self::TYPES, true)) {
                    $errors[] = "نوع الحقل «{$k}» غير مدعوم.";
                }
                if (blank($f['label'] ?? null)) {
                    $errors[] = "الحقل «{$k}» بلا تسمية.";
                }
                if (in_array($f['type'] ?? '', ['select', 'radio', 'checkbox_multi'], true) && count($f['options'] ?? []) < 1) {
                    $errors[] = "الحقل «{$k}» يحتاج خيارات.";
                }
                if (($f['type'] ?? '') === 'consent' && ! in_array($f['consent_type'] ?? '', self::CONSENT_TYPES, true)) {
                    $errors[] = "حقل الموافقة «{$k}» يحتاج نوع موافقة معروفًا.";
                }
                if (isset($f['show_if']['field'])) {
                    $deps[$k] = $f['show_if']['field'];
                }
            }
        }
        foreach ($deps as $field => $on) {
            if (! isset($keys[$on])) {
                $errors[] = "الحقل «{$field}» يعتمد على حقل غير موجود «{$on}».";
            }
        }
        // دورة منطقية في الشروط
        foreach (array_keys($deps) as $start) {
            $seen = [$start];
            $cur = $deps[$start];
            while (isset($deps[$cur])) {
                if (in_array($cur, $seen, true)) {
                    $errors[] = "دورة منطقية بين شروط الحقول عند «{$cur}».";
                    break 2;
                }
                $seen[] = $cur;
                $cur = $deps[$cur];
            }
            if ($cur === $start) {
                $errors[] = "دورة منطقية بين شروط الحقول عند «{$start}».";
                break;
            }
        }

        return array_values(array_unique($errors));
    }

    /** هل الحقل ظاهر وفق الشرط والسياق؟ */
    public function visible(array $field, array $data, array $context): bool
    {
        $cond = $field['show_if'] ?? null;
        if (! $cond) {
            return true;
        }
        $actual = isset($cond['field']) ? Arr::get($data, $cond['field']) : Arr::get($context, $cond['context'] ?? '');
        if (array_key_exists('equals', $cond)) {
            return is_array($actual) ? in_array($cond['equals'], $actual, false) : (string) $actual === (string) $cond['equals'];
        }
        if (isset($cond['in'])) {
            $set = array_map('strval', $cond['in']);

            return is_array($actual) ? (bool) array_intersect($set, array_map('strval', $actual)) : in_array((string) $actual, $set, true);
        }

        return true;
    }

    /**
     * @return array{0: array<string,string>, 1: array<string,mixed>} [errors, cleaned]
     */
    public function validate(array $schema, array $data, array $context, ?int $userId = null, bool $draft = false): array
    {
        $errors = [];
        $clean = [];
        foreach ($schema['sections'] ?? [] as $section) {
            foreach ($section['fields'] ?? [] as $f) {
                $k = $f['key'];
                if (! $this->visible($f, $data, $context)) {
                    continue; // الحقول المخفية لا تُلزم ولا تُحفظ
                }
                $v = $data[$k] ?? null;
                $empty = $v === null || $v === '' || $v === [] || $v === false;
                $required = ! empty($f['required']) && ! $draft;
                if ($empty) {
                    if ($required) {
                        $errors[$k] = $f['error'] ?? 'هذا الحقل مطلوب.';
                    }
                    if (($f['type'] ?? '') === 'consent') {
                        $clean[$k] = false;
                    }
                    continue;
                }
                $msg = $this->check($f, $v, $userId);
                if ($msg) {
                    $errors[$k] = $f['error'] ?? $msg;
                    continue;
                }
                $clean[$k] = $this->normalize($f, $v);
            }
        }

        return [$errors, $clean];
    }

    private function check(array $f, mixed $v, ?int $userId): ?string
    {
        $opts = array_map(fn ($o) => (string) $o['value'], $f['options'] ?? []);
        switch ($f['type']) {
            case 'text':
            case 'textarea':
                if (! is_string($v)) {
                    return 'قيمة غير صالحة.';
                }
                $max = $f['max'] ?? ($f['type'] === 'text' ? 200 : 3000);
                if (mb_strlen($v) > $max) {
                    return "الحد الأقصى {$max} حرفًا.";
                }
                if (isset($f['min']) && mb_strlen($v) < $f['min']) {
                    return "الحد الأدنى {$f['min']} أحرف.";
                }

                return null;
            case 'email':
                return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'بريد إلكتروني غير صالح.';
            case 'phone':
                return preg_match('/^\+?[0-9\s\-]{8,16}$/', (string) $v) ? null : 'رقم جوال غير صالح.';
            case 'number':
                if (! is_numeric($v)) {
                    return 'أدخل رقمًا.';
                }
                if (isset($f['min']) && $v < $f['min']) {
                    return "القيمة أقل من {$f['min']}.";
                }
                if (isset($f['max']) && $v > $f['max']) {
                    return "القيمة أكبر من {$f['max']}.";
                }

                return null;
            case 'date':
                return strtotime((string) $v) ? null : 'تاريخ غير صالح.';
            case 'select':
            case 'radio':
                return in_array((string) $v, $opts, true) ? null : 'اختيار غير صالح.';
            case 'checkbox_multi':
                if (! is_array($v)) {
                    return 'اختيار غير صالح.';
                }
                foreach ($v as $one) {
                    if (! in_array((string) $one, $opts, true)) {
                        return 'اختيار غير صالح.';
                    }
                }

                return null;
            case 'consent':
                return $v === true || $v === 'true' || $v === 1 || $v === '1' || $v === 'on' ? null : 'يلزم الموافقة للمتابعة.';
            case 'file':
                $ok = $userId && PrivateFile::where('id', (int) $v)->where('owner_id', $userId)->exists();

                return $ok ? null : 'ملف غير صالح.';
        }

        return 'نوع غير معروف.';
    }

    private function normalize(array $f, mixed $v): mixed
    {
        return match ($f['type']) {
            'number' => $v + 0,
            'consent' => true,
            'file' => (int) $v,
            'text', 'textarea', 'email', 'phone' => trim(strip_tags((string) $v)),
            default => $v,
        };
    }

    /** الحقول المرئية فقط (للمعاينة والعرض). */
    public function visibleSchema(array $schema, array $data, array $context): array
    {
        foreach ($schema['sections'] ?? [] as $si => $section) {
            $schema['sections'][$si]['fields'] = array_values(array_filter(
                $section['fields'] ?? [],
                fn ($f) => $this->visible($f, $data, $context)
            ));
        }

        return $schema;
    }
}
