<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Consent;
use App\Models\ContentUnit;
use App\Models\DevelopmentPlan;
use App\Models\EvidenceItem;
use App\Models\ImportedResult;
use App\Models\Instrument;
use App\Models\MentorAssignment;
use App\Models\Observation;
use App\Models\PersonalCard;
use App\Models\PrivateFile;
use App\Models\Quiz;
use App\Models\Registration;
use App\Models\Report;
use App\Models\RoleCard;
use App\Models\StageRequirement;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\UnitProgress;
use App\Services\AiAssistant;
use App\Services\AutomationEngine;
use App\Services\CertificateService;
use App\Services\FormEngine;
use App\Services\InstrumentService;
use App\Services\PdfService;
use App\Services\QuizService;
use App\Services\ReportBuilder;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Html;
use App\Support\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** واجهة المستفيد: رحلتي، بطاقتي، تعلمي، تجاربي، خطتي، شهاداتي، دليل مكامن، الإعدادات. */
class JourneyController extends Controller
{
    public const STATUS = [
        'incomplete' => 'تسجيل غير مكتمل', 'pending_review' => 'بانتظار مراجعة', 'accepted' => 'مقبول', 'in_progress' => 'قيد التنفيذ',
        'needs_completion' => 'يحتاج استكمالًا', 'awaiting_mentor' => 'بانتظار مرشد', 'completed' => 'مكتمل',
        'role_trial' => 'تجربة دور جارية', 'followup_done' => 'متابعة مكتملة', 'withdrawn' => 'منسحب',
    ];

    public function __construct(private TrackEngine $tracks, private FormEngine $forms)
    {
    }

    private function reg(Request $request): ?Registration
    {
        $q = Registration::where('user_id', $request->user()->id)->where('status', '!=', 'withdrawn');
        if ($request->query('reg')) {
            $q->where('id', (int) $request->query('reg'));
        }

        return $q->latest('id')->first();
    }

    private function url(StageRequirement $r): ?string
    {
        return match ($r->type) {
            'lesson' => route('learn.show', $r->ref_key), 'quiz' => route('quiz.show', $r->ref_key),
            'task' => route('tasks.show', $r->ref_key), 'instrument' => route('instrument.show', $r->ref_key),
            'external_result' => route('results'), 'observation', 'reflection' => route('evidence'), 'plan' => route('plan'), 'observation_card' => route('cards'),
            default => null,
        };
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $reg = $this->reg($request);
        $progress = null;
        if ($reg && $reg->status !== 'incomplete' && $reg->status !== 'pending_review') {
            $progress = $this->tracks->progress($reg);
            $reqUrls = StageRequirement::whereIn('id', collect($progress['stages'])->flatMap(fn ($s) => collect($s['requirements'])->pluck('id')))->get()->keyBy('id');
            foreach ($progress['stages'] as &$s) {
                foreach ($s['requirements'] as &$r) {
                    $r['url'] = $s['unlocked'] ? $this->url($reqUrls[$r['id']]) : null;
                    $r['waits_for'] = in_array($r['type'], ['review', 'role_trial'], true) ? 'مراجعة أو اعتماد بشري' : null;
                }
            }
            unset($s, $r);
            if ($progress['next']) {
                $progress['next']['requirement']['url'] = $this->url($reqUrls[$progress['next']['requirement']['id']]);
            }
        }
        $pendingReviews = [
            'results' => ImportedResult::where('user_id', $u->id)->where('review_status', '!=', 'reviewed_by_practitioner')->count(),
            'tasks' => TaskSubmission::where('user_id', $u->id)->whereIn('status', ['submitted', 'needs_changes'])->count(),
        ];

        return Inertia::render('Journey/Index', [
            'registration' => $reg ? [
                'id' => $reg->id, 'status' => $reg->status, 'status_label' => self::STATUS[$reg->status] ?? $reg->status,
                'track' => $reg->trackVersion->track->name, 'club' => $reg->club->name, 'cohort' => $reg->cohort?->name,
                'decision_reason' => $reg->decision_reason,
            ] : null,
            'progress' => $progress, 'pending_reviews' => $pendingReviews,
            'notifications' => AppNotification::where('user_id', $u->id)->latest()->limit(5)->get(['id', 'title', 'body', 'url', 'read_at']),
        ]);
    }

    // ---- التسجيل ----
    public function registration(Request $request)
    {
        $reg = $this->reg($request);
        abort_unless($reg, 404, 'لا يوجد تسجيل نشط.');
        $schema = $reg->formVersion?->schema ?? ['sections' => []];
        $ctx = $this->ctx($reg);
        $data = $reg->draft_data ?? $reg->data ?? [];

        return Inertia::render('Journey/Registration', [
            'registration' => ['id' => $reg->id, 'status' => $reg->status, 'status_label' => self::STATUS[$reg->status], 'reason' => $reg->decision_reason, 'locked' => in_array($reg->status, ['pending_review', 'accepted', 'in_progress', 'completed'], true)],
            'schema' => $schema, 'data' => (object) $data, 'context' => $ctx,
        ]);
    }

    private function ctx(Registration $reg): array
    {
        return ['age_group' => $reg->user->age_group, 'track' => $reg->trackVersion->track->key, 'club' => (string) $reg->club_id];
    }

    public function saveDraft(Request $request)
    {
        $reg = $this->reg($request);
        abort_unless($reg && in_array($reg->status, ['incomplete', 'needs_completion'], true), 422);
        $schema = $reg->formVersion->schema;
        $raw = (array) $request->input('data', []);
        $keys = collect($schema['sections'] ?? [])->flatMap(fn ($sec) => collect($sec['fields'] ?? [])->pluck('key'))->all();
        // المسودة تحفظ ما كتبه المستخدم كما هو (للحقول المعرفة فقط)؛ التحقق الكامل عند الإرسال
        $draft = array_intersect_key($raw, array_flip($keys));
        $reg->update(['draft_data' => $draft]);

        return back()->with('success', 'حُفظت المسودة.');
    }

    public function submitRegistration(Request $request)
    {
        $u = $request->user();
        $reg = $this->reg($request);
        abort_unless($reg && in_array($reg->status, ['incomplete', 'needs_completion'], true), 422);
        $raw = (array) $request->input('data', []);
        $ctx = $this->ctx($reg);
        $ctx['age_group'] = $raw['age_group'] ?? $ctx['age_group'];
        [$errors, $clean] = $this->forms->validate($reg->formVersion->schema, $raw, $ctx, $u->id);
        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }
        // حقول الهوية تُحدّث حساب المستفيد؛ لا يقبل الطلب club_id أو الأدوار
        $u->forceFill(array_filter([
            'certificate_name' => $clean['certificate_name'] ?? null,
            'age_group' => in_array($clean['age_group'] ?? null, ['adult', 'youth', 'minor'], true) ? $clean['age_group'] : null,
            'phone' => $clean['phone'] ?? null,
        ], fn ($v) => $v !== null))->save();
        foreach ($reg->formVersion->schema['sections'] ?? [] as $sec) {
            foreach ($sec['fields'] as $f) {
                if (($f['type'] ?? '') === 'consent' && ! empty($clean[$f['key']])) {
                    Consent::updateOrCreate(['user_id' => $u->id, 'type' => $f['consent_type']], ['granted' => true, 'granted_at' => now(), 'revoked_at' => null, 'version' => (string) $reg->formVersion->version]);
                }
            }
        }
        $reg->update(['data' => $clean, 'draft_data' => null, 'status' => 'pending_review', 'submitted_at' => now(), 'decision_reason' => null]);

        return redirect()->route('journey')->with('success', 'أُرسل تسجيلك للمراجعة.');
    }

    // ---- بطاقتي ----
    public function card(Request $request)
    {
        $u = $request->user();
        $card = PersonalCard::firstOrNew(['user_id' => $u->id]);

        return Inertia::render('Journey/Card', ['card' => $card->content ?? (object) []]);
    }

    public function saveCard(Request $request)
    {
        $d = $request->validate([
            'strengths' => 'nullable|string|max:2000', 'evidence' => 'nullable|string|max:2000', 'asked_of_me' => 'nullable|string|max:2000',
            'proven_skills' => 'nullable|string|max:2000', 'environment' => 'nullable|string|max:2000', 'role_to_try' => 'nullable|string|max:300',
            'purpose' => 'nullable|string|max:1000', 'first_step' => 'nullable|string|max:500',
        ]);
        $reg = $this->reg($request);
        PersonalCard::updateOrCreate(['user_id' => $request->user()->id], ['registration_id' => $reg?->id, 'content' => $d]);

        return back()->with('success', 'حُفظت بطاقتك.');
    }

    // ---- التعلم ----
    public function learn(Request $request)
    {
        $u = $request->user();
        $clubIds = Access::clubIds($u, Role::all());
        $units = ContentUnit::where('status', 'published')->where(fn ($q) => $q->whereNull('club_id')->orWhereIn('club_id', $clubIds))->orderBy('lesson_no')->orderBy('position')->get();
        $prog = UnitProgress::where('user_id', $u->id)->get()->keyBy('unit_id');

        return Inertia::render('Journey/Learn', ['units' => $units->map(fn ($x) => [
            'key' => $x->key, 'no' => $x->lesson_no, 'title' => $x->title, 'objective' => $x->objective, 'minutes' => $x->minutes, 'kind' => $x->kind,
            'completed' => (bool) ($prog[$x->id]->completed_at ?? false),
        ])]);
    }

    public function unit(Request $request, string $key)
    {
        $u = ContentUnit::where('key', $key)->where('status', 'published')->firstOrFail();
        $p = UnitProgress::firstOrCreate(['user_id' => $request->user()->id, 'unit_id' => $u->id], ['opened_at' => now(), 'unit_version' => $u->version]);
        $all = ContentUnit::where('status', 'published')->orderBy('lesson_no')->get(['key', 'title', 'lesson_no']);
        $idx = $all->search(fn ($x) => $x->key === $u->key);

        return Inertia::render('Journey/Unit', [
            'unit' => [
                'key' => $u->key, 'no' => $u->lesson_no, 'title' => $u->title, 'objective' => $u->objective, 'minutes' => $u->minutes, 'source' => $u->source, 'rights' => $u->rights,
                'version' => $u->version, 'kind' => $u->kind, 'body' => Html::clean($u->body), 'example' => $u->example, 'media_url' => Html::safeUrl($u->media_url),
                'accessibility_alt' => $u->accessibility_alt, 'activity_prompt' => $u->activity_prompt, 'completion_method' => $u->completion_method,
                'question' => $u->comprehension ? ['question' => $u->comprehension['question'], 'options' => $u->comprehension['options']] : null,
            ],
            'progress' => ['completed' => (bool) $p->completed_at, 'reflection' => $p->reflection],
            'prev' => $idx > 0 ? $all[$idx - 1] : null, 'next' => $idx !== false && $idx < $all->count() - 1 ? $all[$idx + 1] : null,
        ]);
    }

    /** فتح الملف أو تشغيل الفيديو لا يكفي: يلزم سؤال استيعاب أو تأمل أو تطبيق. التطبيق (النشاط) اختياري ويُحفظ إن كُتب. */
    public function completeUnit(Request $request, string $key)
    {
        $u = ContentUnit::where('key', $key)->where('status', 'published')->firstOrFail();
        $user = $request->user();
        $p = UnitProgress::firstOrCreate(['user_id' => $user->id, 'unit_id' => $u->id], ['opened_at' => now()]);
        $activity = trim(strip_tags((string) $request->input('reflection', '')));
        if ($u->completion_method === 'comprehension' && $u->comprehension) {
            $ans = $request->validate(['answer' => 'required|string|max:32'], ['answer.required' => 'اختر إجابة سؤال الاستيعاب.'])['answer'];
            if ((string) $ans !== (string) $u->comprehension['correct']) {
                return back()->withErrors(['answer' => 'الإجابة غير صحيحة، راجع نص الدرس وأعد المحاولة.']);
            }
            $p->update(['answer' => ['value' => $ans], 'reflection' => $activity !== '' ? $activity : $p->reflection, 'completed_at' => $p->completed_at ?? now(), 'unit_version' => $u->version]);
        } else {
            $text = $request->validate(['reflection' => 'required|string|min:40|max:3000'], ['reflection.min' => 'اكتب تأملًا لا يقل عن 40 حرفًا يبين ما فهمته.'])['reflection'];
            $p->update(['reflection' => trim(strip_tags($text)), 'completed_at' => $p->completed_at ?? now(), 'unit_version' => $u->version]);
        }
        $this->tracks->onEvent($user);

        return back()->with('success', 'سُجّل إكمال الدرس.');
    }

    // ---- الاختبارات ----
    public function quiz(Request $request, string $key, QuizService $svc)
    {
        $q = Quiz::where('key', $key)->where('status', 'published')->firstOrFail();
        $last = \App\Models\QuizAttempt::where('quiz_id', $q->id)->where('user_id', $request->user()->id)->latest('id')->first();
        $qs = $q->mode === 'bank' ? $svc->draw($q) : $q->questions;
        $map = fn ($x) => ['id' => $x->id, 'text' => $x->text, 'options' => $x->options];

        return Inertia::render('Journey/Quiz', [
            'quiz' => ['key' => $q->key, 'title' => $q->title, 'description' => $q->description, 'pass_percent' => $q->pass_percent, 'practice' => (bool) $q->practice_enabled, 'note' => 'معيار النجاح إعداد تشغيل محلي قابل للتعديل وليس معيارًا علميًا.',
                'questions' => $qs->map($map)->values()],
            'draw' => $q->mode === 'bank' ? $svc->token($q, $qs) : null,
            'last' => $last ? ['percent' => $last->percent, 'passed' => $last->passed, 'review' => $last->snapshot] : null,
            'token' => (string) Str::uuid(),
        ]);
    }

    public function submitQuiz(Request $request, string $key, QuizService $svc)
    {
        $q = Quiz::where('key', $key)->firstOrFail();
        $d = $request->validate(['answers' => 'required|array', 'token' => 'required|string|max:64', 'draw' => 'nullable|string']);
        $svc->submit($request->user(), $q, $d['answers'], 'quiz:'.$request->user()->id.':'.$d['token'], $this->reg($request), $d['draw'] ?? null);

        return redirect()->route('quiz.show', $key);
    }

    /** وضع التدريب: تفسير فوري، لا يُسجَّل ولا يكمل متطلبًا. */
    public function practice(Request $request, string $key, QuizService $svc)
    {
        $q = Quiz::where('key', $key)->where('status', 'published')->where('practice_enabled', true)->firstOrFail();
        $qs = $q->mode === 'bank' ? $svc->draw($q) : $q->questions;

        return Inertia::render('Journey/QuizPractice', ['quiz' => ['key' => $q->key, 'title' => $q->title], 'questions' => $qs->map(fn ($x) => ['id' => $x->id, 'text' => $x->text, 'options' => $x->options])->values()]);
    }

    public function practiceCheck(Request $request, QuizService $svc)
    {
        $d = $request->validate(['question_id' => 'required|integer', 'answer' => 'required|string|max:16']);

        return response()->json($svc->practiceCheck($d['question_id'], $d['answer']));
    }

    // ---- الأدوات ----
    /** أدواتي: المسندة لمساري/دفعتي. */
    public function instruments(Request $request)
    {
        $u = $request->user();
        $reg = $this->reg($request);
        $ids = \App\Models\InstrumentAssignment::where('active', true)
            ->where(fn ($q) => $q->when($reg, fn ($w) => $w->where('track_id', $reg->trackVersion->track_id)->orWhere('cohort_id', $reg->cohort_id)))
            ->pluck('instrument_id')->unique();
        $list = Instrument::whereIn('id', $ids)->whereNotIn('category', ['club_needs', 'performance'])->get()->map(function ($i) use ($u) {
            $v = $i->currentVersion;
            $a = $v ? Attempt::where('user_id', $u->id)->where('instrument_version_id', $v->id)->latest('id')->first() : null;

            return ['key' => $i->key, 'name' => $i->name, 'description' => $i->description, 'kind_label' => InstrumentService::KIND_LABELS[$i->kind], 'items' => $v?->items()->count() ?? 0,
                'state' => ! $v || $v->status !== 'published' ? 'unavailable' : (! $a ? 'new' : ($a->status === 'in_progress' ? 'running' : 'done')), 'done_at' => $a?->submitted_at?->toDateString()];
        });

        return Inertia::render('Journey/Instruments', ['tools' => $list, 'note' => 'أدوات مكامن المحلية استكشافية غير معيارية، ولا تحل محل مقياس بوصلة الموهبة 4Ti الأصلي.']);
    }

    public function instrument(Request $request, string $key, InstrumentService $svc)
    {
        $i = Instrument::where('key', $key)->firstOrFail();
        abort_if(in_array($i->category, ['club_needs', 'performance'], true), 404);
        $v = $i->currentVersion()->with('items')->first();
        abort_unless($v && $v->status === 'published', 404, 'هذه الأداة غير منشورة.');
        $attempt = Attempt::where('user_id', $request->user()->id)->where('instrument_version_id', $v->id)->latest('id')->first();
        $cfg = $v->config ?? [];
        $order = $attempt?->meta['order'] ?? $v->items->pluck('id')->all();
        $byId = $v->items->keyBy('id');
        $items = collect($order)->map(fn ($id) => $byId[$id] ?? null)->filter()->values()->map(fn ($x, $n) => ['id' => $x->id, 'n' => $n + 1, 'text' => $x->text]);
        $retake = $v->rules['retake'] ?? [];
        $submitted = Attempt::where('user_id', $request->user()->id)->where('instrument_version_id', $v->id)->where('status', 'submitted')->orderByDesc('submitted_at')->get();
        $canRetake = ($retake['allowed'] ?? false) && (! isset($retake['max_attempts']) || $submitted->count() < $retake['max_attempts'])
            && (! isset($retake['cooldown_days']) || ! $submitted->first() || $submitted->first()->submitted_at->lte(now()->subDays($retake['cooldown_days'])));

        return Inertia::render('Journey/Instrument', [
            'instrument' => ['key' => $i->key, 'name' => $i->name, 'description' => $i->description, 'kind_label' => InstrumentService::KIND_LABELS[$i->kind], 'official' => (bool) $i->is_official, 'source_note' => $i->source_note, 'version' => $v->version],
            'config' => ['instructions' => $cfg['instructions'] ?? '', 'result_note' => $cfg['result_note'] ?? '', 'calc_note' => $cfg['calc_note'] ?? '', 'reflections' => $cfg['reflections'] ?? []],
            // لا يُرسل المفتاح ولا رمز المجال؛ الخيارات مشتركة لكل البنود
            'scale' => collect($v->items->first()?->options ?? [])->map(fn ($o) => ['key' => $o['key'], 'label' => $o['label']])->values(),
            'items' => $attempt && $attempt->status === 'in_progress' ? $items : [],
            'attempt' => $attempt ? ['id' => $attempt->id, 'status' => $attempt->status, 'answers' => (object) ($attempt->answers ?? []), 'total' => $v->items->count(),
                'result' => $attempt->status === 'submitted' ? $this->resultView($attempt) : null, 'reflections' => $attempt->meta['reflections'] ?? null] : null,
            'can_retake' => $canRetake, 'token' => (string) Str::uuid(),
        ]);
    }

    private function resultView(Attempt $a): array
    {
        $r = $a->result;
        $dims = collect($a->key_snapshot['dimensions'] ?? [])->mapWithKeys(fn ($d) => [$d['key'] => $d['label']])->all();
        $cfg = $a->version->config ?? [];
        $mean = ($r['mode'] ?? 'rank') === 'mean';

        return [
            'mode' => $r['mode'] ?? 'rank', 'status' => $r['status'], 'answered' => $r['answered'], 'total' => $r['total'], 'scores' => $r['scores'], 'means' => $r['means'] ?? [], 'max_possible' => $r['max_possible'],
            'counts' => $r['counts'] ?? [], 'dimensions' => $dims, 'order' => $r['ranking'] ?? array_keys($dims),
            'top' => $mean ? null : ($r['top'] ?? null), 'tie' => $mean ? [] : ($r['tie'] ?? []), 'interpretation' => $mean ? [] : ($r['interpretation'] ?? []),
            'status_label' => $mean ? 'قراءة لاستجاباتك' : (($r['needs_review'] ?? false) ? 'نتيجة أولية — بانتظار المراجعة' : 'نتيجة مكتملة المعالجة'),
            'note' => $cfg['result_note'] ?? 'الدرجات كما تعرفها الأداة، ولا تمثل نسبة ذكاء ولا احتمال نجاح.', 'calc_note' => $cfg['calc_note'] ?? null,
            'review_status' => $a->review_status, 'review_note' => $a->review_note,
        ];
    }

    public function startInstrument(Request $request, string $key, InstrumentService $svc)
    {
        $v = Instrument::where('key', $key)->firstOrFail()->currentVersion;
        try {
            $svc->start($request->user(), $v, $this->reg($request));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('instrument.show', $key);
    }

    public function autosave(Request $request, int $attempt, InstrumentService $svc)
    {
        $a = Attempt::where('id', $attempt)->where('user_id', $request->user()->id)->firstOrFail();
        $d = $request->validate(['answers' => 'required|array']);
        try {
            $svc->autosave($a, $d['answers']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'saved_at' => now()->toIso8601String()]);
    }

    public function reviewAttempt(Request $request, int $attempt, InstrumentService $svc)
    {
        $a = Attempt::where('id', $attempt)->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($svc->review($a));
    }

    public function submitAttempt(Request $request, int $attempt, InstrumentService $svc)
    {
        $a = Attempt::where('id', $attempt)->where('user_id', $request->user()->id)->firstOrFail();
        $d = $request->validate(['token' => 'required|string|max:64', 'confirm' => 'accepted']);
        try {
            $done = $svc->submit($a, 'attempt:'.$a->id.':'.$d['token']);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('instrument.show', $done->version->instrument->key)->with('success', 'ثُبّتت المحاولة.');
    }

    public function reflect(Request $request, int $attempt, InstrumentService $svc)
    {
        $a = Attempt::where('id', $attempt)->where('user_id', $request->user()->id)->firstOrFail();
        $d = $request->validate(['answers' => 'required|array']);
        try {
            $svc->reflect($a, $d['answers']);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'حُفظ تأملك وسُجّل شاهدًا في ملفك.');
    }

    // ---- نتيجة خارجية ----
    public function results(Request $request)
    {
        return Inertia::render('Journey/Results', [
            'results' => ImportedResult::where('user_id', $request->user()->id)->latest()->get()->map(fn ($r) => [
                'id' => $r->id, 'source' => $r->source, 'performed_on' => $r->performed_on?->toDateString(), 'version_label' => $r->version_label, 'result_text' => $r->result_text,
                'review_status' => $r->review_status, 'review_label' => ['submitted_by_user' => 'مقدمة من المستفيد', 'reviewed_by_practitioner' => 'راجعها الممارس', 'needs_completion' => 'تحتاج استكمالًا'][$r->review_status],
                'review_note' => $r->review_note, 'file' => $r->file ? ['name' => $r->file->original_name, 'url' => FileController::tempUrl($r->file)] : null,
            ]),
            'links' => [
                ['label' => 'مقياس بوصلة الموهبة (4Talents) — يتطلب تسجيل الدخول لدى المصدر', 'url' => 'https://library.4talents.academy/assessment'],
                ['label' => 'برنامج الممارس المعتمد في اكتشاف نقاط القوة الفطرية', 'url' => 'https://ip3.lovable.app/'],
            ],
            'note' => 'مراجعة المرشد المحلي لا تعني أن النتيجة «موثقة من الأكاديمية».',
        ]);
    }

    public function storeResult(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'source' => 'required|string|max:160', 'performed_on' => 'nullable|date|before_or_equal:today', 'version_label' => 'nullable|string|max:80',
            'result_text' => 'required|string|max:4000', 'file_id' => 'nullable|integer',
        ]);
        if (! empty($d['file_id'])) {
            abort_unless(PrivateFile::where('id', $d['file_id'])->where('owner_id', $u->id)->exists(), 422);
        }
        $reg = $this->reg($request);
        $r = ImportedResult::create(['user_id' => $u->id, 'registration_id' => $reg?->id, 'source' => strip_tags($d['source']), 'performed_on' => $d['performed_on'] ?? null,
            'version_label' => $d['version_label'] ?? null, 'result_text' => strip_tags($d['result_text']), 'file_id' => $d['file_id'] ?? null, 'review_status' => 'submitted_by_user']);
        // المتطلب يكتمل عند التقديم ما لم يشترط المسار المراجعة
        $this->tracks->onEvent($u, 'external_result', null, 'imported_result', $r->id, fn ($req) => empty($req->params['requires_review']));
        if ($reg) {
            $this->notifyMentors($reg, 'نتيجة خارجية جديدة بانتظار المراجعة', route('mentor.case', $reg->id));
        }

        return back()->with('success', 'سُجلت نتيجتك بحالة «مقدمة من المستفيد».');
    }

    private function notifyMentors(Registration $reg, string $title, string $url): void
    {
        $ids = MentorAssignment::where('registration_id', $reg->id)->pluck('mentor_id');
        foreach ($ids as $id) {
            AppNotification::create(['user_id' => $id, 'title' => $title, 'body' => 'افتح الحالة للمراجعة.', 'url' => $url]);
        }
    }

    // ---- الشواهد والملاحظات ----
    public function evidence(Request $request)
    {
        $u = $request->user();

        return Inertia::render('Journey/Evidence', [
            'observations' => Observation::where('subject_id', $u->id)->where('observer_id', $u->id)->latest('observed_on')->get(),
            'evidence' => EvidenceItem::where('user_id', $u->id)->latest()->get(['id', 'type', 'title', 'body', 'stance', 'created_at']),
            'prompts' => ['حدثني عن تجربة شاركت فيها.', 'ما النشاط الذي تستمتع به وتستمر فيه؟', 'كيف تعاملت مع تغيير مفاجئ؟', 'كيف اتخذت قرارًا مهمًا؟',
                'ما الأعمال التي يطلبها منك الآخرون عادة؟', 'في أي بيئة تشعر أنك تؤدي أفضل؟', 'ما المهمة التي أنجزتها بسهولة وجودة؟', 'ما موقف خدمت فيه فريقك بصورة واضحة؟'],
            'prompts_note' => 'أسئلة تأمل وملاحظة من إعداد فريق المنصة، وليست أسئلة 4Ti الأصلية.',
        ]);
    }

    public function storeObservation(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'observed_on' => 'required|date|before_or_equal:today', 'context' => 'required|string|max:200', 'task' => 'nullable|string|max:200',
            'event_description' => 'required|string|min:20|max:3000', 'witness' => 'nullable|string|max:200', 'interpretation' => 'nullable|string|max:2000',
            'supports' => 'nullable|string|max:2000', 'contradicts' => 'nullable|string|max:2000', 'next_step' => 'nullable|string|max:1000',
        ]);
        $o = Observation::create(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d) + ['subject_id' => $u->id, 'observer_id' => $u->id, 'kind' => 'self', 'club_id' => Access::currentClubId($u)]);
        EvidenceItem::create(['user_id' => $u->id, 'club_id' => $o->club_id, 'type' => 'self_info', 'title' => Str::limit($d['context'], 80), 'body' => Str::limit($d['event_description'], 400), 'stance' => 'supports', 'source_type' => 'observation', 'source_id' => $o->id, 'created_by' => $u->id]);
        $this->tracks->onEvent($u, 'observation', null, 'observation', $o->id);
        $this->tracks->onEvent($u, 'reflection', null, 'observation', $o->id);

        return back()->with('success', 'أُضيفت الملاحظة.');
    }

    // ---- المهمات ----
    public function tasks(Request $request)
    {
        $u = $request->user();
        $clubIds = Access::clubIds($u, Role::all());
        $subs = TaskSubmission::where('user_id', $u->id)->get()->keyBy('task_id');

        return Inertia::render('Journey/Tasks', ['tasks' => Task::where(fn ($q) => $q->whereNull('club_id')->orWhereIn('club_id', $clubIds))->get()->map(fn ($t) => [
            'key' => $t->key, 'title' => $t->title, 'kind' => $t->kind, 'status' => $subs[$t->id]->status ?? null])]);
    }

    public function task(Request $request, string $key)
    {
        $t = Task::where('key', $key)->firstOrFail();
        $s = TaskSubmission::where('task_id', $t->id)->where('user_id', $request->user()->id)->latest('id')->first();

        return Inertia::render('Journey/Task', [
            'task' => ['key' => $t->key, 'title' => $t->title, 'description' => $t->description, 'criteria' => $t->criteria ?? []],
            'submission' => $s ? ['status' => $s->status, 'body' => $s->body, 'feedback' => $s->feedback, 'criteria_result' => $s->criteria_result, 'reviewed_at' => $s->reviewed_at?->toDateTimeString(), 'file' => $s->file ? ['name' => $s->file->original_name, 'url' => FileController::tempUrl($s->file)] : null] : null,
        ]);
    }

    public function submitTask(Request $request, string $key)
    {
        $u = $request->user();
        $t = Task::where('key', $key)->firstOrFail();
        $d = $request->validate(['body' => 'required|string|min:30|max:6000', 'file_id' => 'nullable|integer']);
        if (! empty($d['file_id'])) {
            abort_unless(PrivateFile::where('id', $d['file_id'])->where('owner_id', $u->id)->exists(), 422);
        }
        $reg = $this->reg($request);
        $existing = TaskSubmission::where('task_id', $t->id)->where('user_id', $u->id)->latest('id')->first();
        abort_if($existing && $existing->status === 'accepted', 422, 'المهمة مقبولة مسبقًا.');
        $mentor = $reg ? MentorAssignment::where('registration_id', $reg->id)->value('mentor_id') : null;
        $sub = $existing && $existing->status === 'needs_changes'
            ? tap($existing)->update(['body' => strip_tags($d['body']), 'file_id' => $d['file_id'] ?? $existing->file_id, 'status' => 'submitted', 'feedback' => $existing->feedback])
            : TaskSubmission::create(['task_id' => $t->id, 'user_id' => $u->id, 'registration_id' => $reg?->id, 'club_id' => $reg?->club_id, 'evaluator_id' => $mentor, 'body' => strip_tags($d['body']), 'file_id' => $d['file_id'] ?? null, 'status' => 'submitted']);
        if ($mentor) {
            AppNotification::create(['user_id' => $mentor, 'title' => 'تسليم مهمة جديد', 'body' => 'مهمة بانتظار التقييم.', 'url' => route('mentor.case', $reg->id)]);
        }
        app(AutomationEngine::class)->dispatch('task.submitted', $u, ['club_id' => $reg?->club_id, 'ref_id' => $sub->id, 'registration_id' => $reg?->id]);

        return redirect()->route('tasks.show', $key)->with('success', 'سُلّمت المهمة وبانتظار المراجعة.');
    }

    // ---- خطة التنمية ----
    public function plan(Request $request)
    {
        $p = DevelopmentPlan::where('user_id', $request->user()->id)->latest('id')->first();

        return Inertia::render('Journey/Plan', ['plan' => $p, 'roles' => RoleCard::orderBy('position')->get(['id', 'name'])]);
    }

    public function savePlan(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'goal' => 'required|string|max:300', 'target_role_card_id' => 'nullable|exists:role_cards,id',
            'skills' => 'nullable|array|max:8', 'skills.*' => 'string|max:120', 'readings' => 'nullable|array|max:8', 'readings.*' => 'string|max:200',
            'relationships' => 'nullable|array|max:8', 'relationships.*' => 'string|max:200', 'experts' => 'nullable|array|max:8', 'experts.*' => 'string|max:200',
            'practice' => 'nullable|string|max:2000', 'due_on' => 'nullable|date|after:yesterday', 'indicator' => 'nullable|string|max:300',
        ]);
        $reg = $this->reg($request);
        $plan = DevelopmentPlan::where('user_id', $u->id)->latest('id')->first();
        $payload = array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d);
        $plan = $plan ? tap($plan)->update($payload) : DevelopmentPlan::create($payload + ['user_id' => $u->id, 'registration_id' => $reg?->id, 'status' => 'draft']);
        if (filled($d['practice'] ?? null) && filled($d['due_on'] ?? null) && filled($d['indicator'] ?? null)) {
            $plan->update(['status' => 'active']);
            $this->tracks->onEvent($u, 'plan', null, 'plan', $plan->id);
        }

        return back()->with('success', 'حُفظت الخطة.');
    }

    // ---- الشهادات ----
    public function certificates(Request $request, CertificateService $svc)
    {
        $u = $request->user();
        $reg = $this->reg($request);

        return Inertia::render('Journey/Certificates', [
            'issued' => Certificate::where('user_id', $u->id)->with('template')->latest('issued_at')->get()->map(fn ($c) => [
                'code' => $c->code, 'title' => $c->snapshot['title'], 'status' => $c->status, 'issued_at' => $c->issued_at->toDateString(), 'verify_url' => route('verify.show', $c->code), 'full_name_public' => $c->full_name_public]),
            'available' => CertificateTemplate::where('active', true)->get()->map(function ($t) use ($svc, $u, $reg) {
                $unmet = $svc->unmet($u, $t, $reg);

                return ['key' => $t->key, 'title' => $t->title, 'eligible' => ! $unmet, 'unmet' => $unmet];
            }),
            'disclaimer' => CertificateService::DISCLAIMER,
        ]);
    }

    public function issueCertificate(Request $request, string $key, CertificateService $svc)
    {
        $tpl = CertificateTemplate::where('key', $key)->firstOrFail();
        try {
            $svc->issue($request->user(), $tpl, $this->reg($request));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'صدرت الشهادة.');
    }

    public function certificatePdf(Request $request, string $code, PdfService $pdf)
    {
        $c = Certificate::where('code', $code)->where('user_id', $request->user()->id)->firstOrFail();

        return response($pdf->certificate($c), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="makamin-certificate.pdf"']);
    }

    public function toggleCertificatePublic(Request $request, string $code)
    {
        $c = Certificate::where('code', $code)->where('user_id', $request->user()->id)->firstOrFail();
        $c->update(['full_name_public' => $request->boolean('full')]);
        if ($c->full_name_public) {
            Consent::updateOrCreate(['user_id' => $request->user()->id, 'type' => 'certificate_publish'], ['granted' => true, 'granted_at' => now(), 'revoked_at' => null]);
        }

        return back();
    }

    // ---- التقرير وبطاقة مكامن ----
    public function report(Request $request, ReportBuilder $rb)
    {
        $u = $request->user();
        $saved = Report::where('user_id', $u->id)->latest('id')->first();

        return Inertia::render('Journey/Report', [
            'report' => $saved ? ['id' => $saved->id, 'status' => $saved->status, 'data' => $saved->snapshot, 'reviewer' => $saved->reviewer?->name, 'reviewed_at' => $saved->reviewed_at?->toDateString(),
                'share' => $saved->share_token_hash && ! $saved->share_revoked_at && $saved->share_expires_at?->isFuture() ? ['fields' => $saved->share_fields, 'expires_at' => $saved->share_expires_at->toDateString()] : null] : null,
            'labels' => ReportBuilder::SOURCE_LABELS, 'shareable' => ['name' => 'الاسم', 'tendencies' => 'الميول كما تصفها الأداة', 'proven_skills' => 'مهارات مثبتة', 'role_suggestions' => 'أدوار مقترحة للتجربة'],
        ]);
    }

    public function buildReport(Request $request, ReportBuilder $rb)
    {
        $u = $request->user();
        $r = Report::create(['user_id' => $u->id, 'registration_id' => $this->reg($request)?->id, 'snapshot' => $rb->build($u, $this->reg($request)), 'status' => 'draft']);
        Audit::log($u, 'report.build', $r);

        return back()->with('success', 'حُدّث تقريرك (مسودة بانتظار مراجعة المرشد).');
    }

    public function reportPdf(Request $request, PdfService $pdf)
    {
        $r = Report::where('user_id', $request->user()->id)->latest('id')->firstOrFail();
        Audit::log($request->user(), 'report.export', $r);

        return response($pdf->report($r), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="makamin-report.pdf"']);
    }

    /** مشاركة اختيارية: حقول يحددها صاحبها، رابط قابل للإلغاء، صلاحية زمنية. لا تنشر التقرير كاملًا. */
    public function shareReport(Request $request)
    {
        $d = $request->validate(['fields' => 'required|array|min:1', 'fields.*' => 'in:name,tendencies,proven_skills,role_suggestions', 'days' => 'required|integer|min:1|max:90']);
        $r = Report::where('user_id', $request->user()->id)->latest('id')->firstOrFail();
        $token = Str::random(40);
        $r->update(['share_token_hash' => hash('sha256', $token), 'share_fields' => $d['fields'], 'share_expires_at' => now()->addDays($d['days']), 'share_revoked_at' => null]);

        return back()->with('success', 'رابط المشاركة: '.route('share.show', $token).' (يظهر مرة واحدة، احفظه).');
    }

    public function revokeShare(Request $request)
    {
        Report::where('user_id', $request->user()->id)->whereNotNull('share_token_hash')->update(['share_revoked_at' => now()]);

        return back()->with('success', 'أُلغي رابط المشاركة.');
    }

    // ---- دليل مكامن ----
    public function guide(Request $request, AiAssistant $ai)
    {
        return Inertia::render('Journey/Guide', ['status' => $ai->status(), 'history' => \App\Models\AiRequest::where('user_id', $request->user()->id)->latest()->limit(10)->get(['purpose', 'status', 'output', 'created_at'])]);
    }

    public function ask(Request $request, AiAssistant $ai)
    {
        $d = $request->validate(['message' => 'required|string|min:5|max:1500', 'purpose' => 'required|in:explain,evidence_help,plan_suggest,report_draft']);
        $res = $ai->ask($request->user(), $d['purpose'], $d['message'], Access::currentClubId($request->user()));

        return back()->with('ai', $res);
    }

    // ---- الإعدادات ----
    public function settings(Request $request)
    {
        $u = $request->user();

        return Inertia::render('Journey/Settings', [
            'profile' => ['name' => $u->name, 'certificate_name' => $u->certificate_name, 'phone' => $u->phone, 'email' => $u->email, 'verified' => (bool) $u->email_verified_at, 'mfa' => (bool) $u->two_factor_confirmed_at],
            'consents' => collect(FormEngine::CONSENT_TYPES)->map(fn ($t) => [
                'type' => $t, 'label' => ['participation' => 'المشاركة في الرحلة', 'certificate_publish' => 'نشر الاسم الكامل في التحقق من الشهادة', 'story_publish' => 'نشر قصة أو أثر',
                    'ai_processing' => 'معالجة بياناتي بالذكاء الاصطناعي عند طلبي', 'data_use' => 'استخدام بياناتي لأغراض التحسين', 'leaderboard' => 'الظهور في لوحة الترتيب'][$t],
                'granted' => $u->consents()->where('type', $t)->where('granted', true)->whereNull('revoked_at')->exists()]),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $u = $request->user();
        $d = $request->validate(['name' => 'required|string|max:120', 'certificate_name' => 'required|string|max:120', 'phone' => 'nullable|string|max:32']);
        $u->forceFill(array_map('strip_tags', $d))->save();

        return back()->with('success', 'حُفظت البيانات.');
    }

    public function saveConsent(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:'.implode(',', FormEngine::CONSENT_TYPES), 'granted' => 'required|boolean']);
        $u = $request->user();
        Consent::updateOrCreate(['user_id' => $u->id, 'type' => $d['type']], $d['granted']
            ? ['granted' => true, 'granted_at' => now(), 'revoked_at' => null]
            : ['granted' => false, 'revoked_at' => now()]);
        Audit::log($u, 'consent.'.($d['granted'] ? 'grant' : 'revoke'), null, ['type' => $d['type']]);

        return back()->with('success', 'حُدّثت الموافقة.');
    }

    public function changePassword(Request $request)
    {
        $d = $request->validate(['current_password' => 'required', 'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers()]]);
        $u = $request->user();
        if (! Hash::check($d['current_password'], $u->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }
        $u->forceFill(['password' => $d['password']])->save();

        return back()->with('success', 'تم تغيير كلمة المرور.');
    }

    public function notifications(Request $request)
    {
        $n = AppNotification::where('user_id', $request->user()->id)->latest()->limit(50)->get();
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return Inertia::render('Journey/Notifications', ['items' => $n]);
    }
}
