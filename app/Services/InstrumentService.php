<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Instrument;
use App\Models\InstrumentVersion;
use App\Models\Registration;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class InstrumentService
{
    public const KIND_LABELS = [
        'external' => 'نتيجة خارجية',
        'licensed' => 'مقياس أصلي مرخص داخل المنصة',
        'local_exploratory' => 'أداة استكشافية محلية غير معيارية',
    ];

    public function __construct(private InstrumentScorer $scorer, private TrackEngine $tracks)
    {
    }

    /** يمنع نشر أداة تجريبية أو غير مرخصة بوصفها المقياس الرسمي. */
    public function publish(InstrumentVersion $v, User $by): InstrumentVersion
    {
        $i = $v->instrument;
        $errors = [];
        if ($v->items()->count() < 1) {
            $errors[] = 'لا توجد بنود في هذه النسخة.';
        }
        if (empty($v->scoring_key)) {
            $errors[] = 'مفتاح التصحيح غير مدخل.';
        }
        if (empty($v->dimensions)) {
            $errors[] = 'الأبعاد غير معرفة.';
        }
        if ($i->kind === 'external') {
            $errors[] = 'الأداة الخارجية لا تحتوي بنودًا للنشر داخل المنصة.';
        }
        if ($i->kind === 'local_exploratory' && $i->is_official) {
            $errors[] = 'لا يجوز وسم أداة استكشافية محلية بأنها رسمية.';
        }
        if ($v->is_synthetic && ! config('makamin.demo_mode')) {
            $errors[] = 'نموذج التصحيح المصطنع مخصص لبيئة العرض فقط ولا يُنشر في الإنتاج.';
        }
        if ($i->kind === 'licensed') {
            if ($v->is_synthetic) {
                $errors[] = 'المقياس المرخص لا يجوز أن يستخدم تصحيحًا مصطنعًا.';
            }
            if (blank($i->rights_note) || blank($i->source_note)) {
                $errors[] = 'يلزم توثيق المصدر وإذن الاستخدام قبل النشر باسم الأداة الأصلية.';
            }
            if (! $v->approved_by) {
                $errors[] = 'يلزم اعتماد مسؤول المنهجية قبل النشر.';
            }
        }
        if ($errors) {
            throw new \DomainException(implode(' | ', $errors));
        }
        DB::transaction(function () use ($v, $i, $by) {
            InstrumentVersion::where('instrument_id', $i->id)->where('status', 'published')->update(['status' => 'archived']);
            $v->update(['status' => 'published', 'published_at' => now()]);
            $i->update(['current_version_id' => $v->id]);
        });
        Audit::log($by, 'instrument.publish', $v, ['instrument' => $i->key, 'version' => $v->version]);

        return $v->refresh();
    }

    public function approve(InstrumentVersion $v, User $officer): void
    {
        $v->update(['approved_by' => $officer->id, 'status' => $v->status === 'published' ? 'published' : 'approved']);
        Audit::log($officer, 'instrument.approve', $v);
    }

    /** يبدأ محاولة أو يستأنف المفتوحة؛ يطبق قواعد الإعادة. */
    public function start(User $user, InstrumentVersion $v, ?Registration $reg = null): Attempt
    {
        $this->assertRunnable($v);
        $open = Attempt::where('user_id', $user->id)->where('instrument_version_id', $v->id)->where('status', 'in_progress')->first();
        if ($open) {
            return $open;
        }
        $retake = $v->rules['retake'] ?? [];
        $done = Attempt::where('user_id', $user->id)->where('instrument_version_id', $v->id)->where('status', 'submitted')->orderByDesc('submitted_at')->get();
        if ($done->isNotEmpty()) {
            if (($retake['allowed'] ?? false) !== true) {
                throw new \DomainException('الإعادة غير متاحة لهذه الأداة.');
            }
            if (isset($retake['max_attempts']) && $done->count() >= $retake['max_attempts']) {
                throw new \DomainException('بلغت الحد الأقصى للمحاولات.');
            }
            if (isset($retake['cooldown_days']) && $done->first()->submitted_at->gt(now()->subDays($retake['cooldown_days']))) {
                throw new \DomainException('يمكنك الإعادة بعد انتهاء مهلة الانتظار.');
            }
        }

        // ترتيب عرض مخلوط يُحفظ مع المحاولة (يثبت عند الاستئناف ولا يكشف رمز المجال)
        $ids = $v->items()->pluck('id')->all();
        if (($v->rules['shuffle'] ?? false) === true) {
            shuffle($ids);
        }

        return Attempt::create([
            'user_id' => $user->id, 'registration_id' => $reg?->id, 'instrument_version_id' => $v->id,
            'status' => 'in_progress', 'answers' => [], 'started_at' => now(), 'meta' => ['order' => $ids],
        ]);
    }

    private function assertRunnable(InstrumentVersion $v): void
    {
        if ($v->status !== 'published') {
            throw new \DomainException('هذه الأداة غير منشورة.');
        }
        if ($v->is_synthetic && ! config('makamin.demo_mode')) {
            throw new \DomainException('الأداة التوضيحية غير متاحة خارج بيئة العرض.');
        }
    }

    /** حفظ تلقائي على الخادم (جزئي). */
    public function autosave(Attempt $attempt, array $answers): Attempt
    {
        abort_if($attempt->status !== 'in_progress', 422, 'المحاولة مثبتة.');
        $v = $attempt->version()->with('items')->first();
        $errs = $this->scorer->validateAnswers($v, $answers);
        if ($errs) {
            throw new \InvalidArgumentException('إجابات غير صالحة.');
        }
        $merged = ($attempt->answers ?? []) + [];
        foreach ($answers as $id => $opt) {
            $merged[(string) $id] = (string) $opt;
        }
        $attempt->update(['answers' => $merged]);

        return $attempt;
    }

    public function review(Attempt $attempt): array
    {
        $v = $attempt->version()->with('items')->first();
        $unanswered = $v->items->filter(fn ($i) => ! isset(($attempt->answers ?? [])[(string) $i->id]))->pluck('id')->values()->all();

        return ['answered' => $v->items->count() - count($unanswered), 'total' => $v->items->count(), 'unanswered_item_ids' => $unanswered];
    }

    /** تأكيد نهائي: تثبيت المحاولة، يمنع الازدواج عند تكرار الطلب. */
    public function submit(Attempt $attempt, string $idempotencyKey): Attempt
    {
        $existing = Attempt::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }
        if ($attempt->status === 'submitted') {
            return $attempt;
        }
        $v = $attempt->version()->with('items')->first();
        $this->assertRunnable($v);
        if (($v->rules['require_complete'] ?? false) === true) {
            $missing = $v->items->count() - count(array_filter(($attempt->answers ?? []), fn ($x) => $x !== null && $x !== ''));
            if ($missing > 0) {
                throw new \DomainException("أكمل الإجابة عن جميع العبارات أولًا (تبقى {$missing}). لا نحتسب الناقص صفرًا.");
            }
        }
        try {
            DB::transaction(function () use ($attempt, $v, $idempotencyKey) {
                $locked = Attempt::whereKey($attempt->id)->lockForUpdate()->first();
                if ($locked->status === 'submitted') {
                    return;
                }
                $result = $this->scorer->score($v, $locked->answers ?? []);
                $locked->update([
                    'status' => 'submitted', 'idempotency_key' => $idempotencyKey, 'submitted_at' => now(),
                    'result' => $result,
                    'key_snapshot' => ['version' => $v->version, 'scoring_key' => $v->scoring_key, 'rules' => $v->rules, 'dimensions' => $v->dimensions,
                        'items' => $v->items->map(fn ($i) => $i->only(['id', 'position', 'text', 'dimension', 'reverse', 'options']))->all()],
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return Attempt::where('idempotency_key', $idempotencyKey)->firstOrFail();
        }
        $attempt->refresh();
        $this->tracks->onEvent($attempt->user, 'instrument', $v->instrument->key, 'attempt', $attempt->id);

        return $attempt;
    }

    /** إجابات التأمل بعد النتيجة: تُحفظ مع المحاولة وتُسجَّل شاهدًا ذاتيًا. */
    public function reflect(Attempt $attempt, array $answers): Attempt
    {
        abort_unless($attempt->status === 'submitted', 422, 'ثبّت المحاولة أولًا.');
        $config = $attempt->version->config['reflections'] ?? [];
        $clean = [];
        foreach ($config as $q) {
            $v = trim(strip_tags((string) ($answers[$q['key']] ?? '')));
            if (mb_strlen($v) < 10) {
                throw new \DomainException('اكتب إجابة لا تقل عن 10 أحرف لكل سؤال تأمل.');
            }
            $clean[$q['key']] = $v;
        }
        $meta = $attempt->meta ?? [];
        $meta['reflections'] = $clean;
        $attempt->update(['meta' => $meta]);
        if (isset($clean['support'])) {
            \App\Models\EvidenceItem::updateOrCreate(
                ['user_id' => $attempt->user_id, 'source_type' => 'attempt_reflection', 'source_id' => $attempt->id],
                ['type' => 'self_info', 'title' => 'موقف يؤيد اهتمامي', 'body' => $clean['support'], 'stance' => 'supports', 'created_by' => $attempt->user_id]
            );
        }
        $this->tracks->onEvent($attempt->user);

        return $attempt;
    }

    public function markReviewed(Attempt $attempt, User $by, ?string $note): void
    {
        $attempt->update(['review_status' => 'reviewed', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => $note]);
        Audit::log($by, 'attempt.review', $attempt);
    }
}
