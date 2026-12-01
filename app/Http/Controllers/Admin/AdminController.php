<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Club;
use App\Models\Cohort;
use App\Models\CompetitionEntry;
use App\Models\Form;
use App\Models\FormVersion;
use App\Models\GuardianLink;
use App\Models\Instrument;
use App\Models\InstrumentItem;
use App\Models\InstrumentVersion;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Registration;
use App\Models\Stage;
use App\Models\StageRequirement;
use App\Models\Track;
use App\Models\TrackVersion;
use App\Models\User;
use App\Services\AiAssistant;
use App\Services\BackupService;
use App\Services\CertificateService;
use App\Services\FormEngine;
use App\Services\InstrumentService;
use App\Services\MetricsService;
use App\Services\PointService;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminController extends Controller
{
    private function admin(Request $r): void
    {
        abort_unless(Access::isAdmin($r->user()), 403, 'هذه الصفحة لمدير المنصة.');
    }

    private function meth(Request $r): void
    {
        abort_unless(Access::hasGlobal($r->user(), [Role::PLATFORM_ADMIN, Role::METHODOLOGY]), 403);
    }

    private function editor(Request $r): void
    {
        abort_unless(Access::hasGlobal($r->user(), [Role::PLATFORM_ADMIN, Role::METHODOLOGY, Role::CONTENT_EDITOR]), 403);
    }

    public function home(Request $request)
    {
        $u = $request->user();
        $sections = [];
        $isAdmin = Access::isAdmin($u);
        $meth = Access::hasGlobal($u, [Role::PLATFORM_ADMIN, Role::METHODOLOGY]);
        $editor = Access::hasGlobal($u, [Role::PLATFORM_ADMIN, Role::METHODOLOGY, Role::CONTENT_EDITOR]);
        $add = fn ($cond, $label, $href) => $cond && ($sections[] = compact('label', 'href'));
        $add($isAdmin, 'الأندية', route('admin.resource', 'clubs'));
        $add($isAdmin, 'المستخدمون والأدوار', route('admin.users'));
        $add($isAdmin || $meth, 'نماذج التسجيل', route('admin.forms'));
        $add($isAdmin || $meth, 'المسارات والمراحل', route('admin.tracks'));
        $add($isAdmin || $meth, 'الأدوات والمقاييس', route('admin.instruments'));
        $add($editor, 'وحدات التعلم', route('admin.resource', 'units'));
        $add($editor, 'اختبارات المعرفة', route('admin.resource', 'quizzes'));
        $add($editor, 'أسئلة الاختبارات', route('admin.resource', 'quiz_questions'));
        $add($editor, 'المهمات التطبيقية', route('admin.resource', 'tasks'));
        $add($editor, 'بطاقات الأدوار', route('admin.resource', 'role_cards'));
        $add($meth, 'قوالب الشهادات', route('admin.resource', 'cert_templates'));
        $add($isAdmin || $meth, 'الشهادات الصادرة', route('admin.certificates'));
        $add($editor, 'المسابقات', route('admin.resource', 'competitions'));
        $add($editor, 'تحديات المسابقات', route('admin.resource', 'challenges'));
        $add($editor, 'الشارات', route('admin.resource', 'badges'));
        $add($isAdmin || $meth, 'مراجعة مشاركات المسابقات', route('admin.entries'));
        $add($isAdmin, 'الأتمتة', route('admin.resource', 'automation'));
        $add($meth, 'قاعدة معرفة المساعد', route('admin.resource', 'knowledge'));
        $add($meth, 'سجل المصادر والفجوات', route('admin.resource', 'sources'));
        $add($editor, 'صفحات الموقع والهوية', route('admin.resource', 'pages'));
        $add($isAdmin || $meth, 'المؤشرات', route('admin.metrics'));
        $add($isAdmin || Access::hasGlobal($u, Role::SUPPORT), 'صحة النظام', route('admin.health'));
        $add($isAdmin, 'سجل التدقيق', route('admin.audit'));
        $add($isAdmin, 'التكاملات والمساعد', route('admin.integrations'));
        $add($isAdmin, 'النسخ الاحتياطي', route('admin.backups'));

        return Inertia::render('Admin/Home', [
            'sections' => $sections,
            'counts' => $isAdmin ? ['users' => User::count(), 'clubs' => Club::count(), 'registrations' => Registration::count(), 'certificates' => Certificate::count()] : null,
        ]);
    }

    // ---- المستخدمون والأدوار ----
    public function users(Request $request)
    {
        $this->admin($request);
        $q = trim((string) $request->query('q'));
        $users = User::with('memberships.club:id,name')->when($q, fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))->orderByDesc('id')->paginate(25)->through(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'active' => $u->is_active, 'demo' => $u->is_demo, 'mfa' => (bool) $u->two_factor_confirmed_at,
            'memberships' => $u->memberships->map(fn ($m) => ['id' => $m->id, 'role' => Role::LABELS[$m->role] ?? $m->role, 'club' => $m->club?->name])]);

        return Inertia::render('Admin/Users', ['users' => $users, 'q' => $q, 'roles' => collect(Role::LABELS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(), 'clubs' => Club::get(['id', 'name']), 'global' => Role::GLOBAL]);
    }

    /** الأدوار الإدارية تصدر بدعوة فقط. */
    public function inviteStaff(Request $request)
    {
        $this->admin($request);
        $d = $request->validate(['role' => 'required|in:'.implode(',', Role::all()), 'club_id' => 'nullable|exists:clubs,id', 'email' => 'required|email', 'days' => 'required|integer|min:1|max:30']);
        $global = in_array($d['role'], Role::GLOBAL, true);
        abort_if(! $global && empty($d['club_id']), 422, 'هذا الدور يتطلب اختيار نادٍ.');
        $token = Str::random(40);
        $inv = Invitation::create(['token_hash' => hash('sha256', $token), 'club_id' => $global ? null : $d['club_id'], 'role' => $d['role'], 'email' => $d['email'], 'max_uses' => 1, 'expires_at' => now()->addDays($d['days']), 'created_by' => $request->user()->id]);
        Audit::log($request->user(), 'invitation.staff', $inv, ['role' => $d['role']], $inv->club_id);

        return back()->with('success', 'رابط الدعوة (يظهر مرة واحدة): '.route('invite.show', $token));
    }

    public function removeMembership(Request $request, Membership $membership)
    {
        $this->admin($request);
        abort_if($membership->user_id === $request->user()->id && $membership->role === Role::PLATFORM_ADMIN, 422, 'لا يمكنك سحب دورك الإداري الأخير بنفسك.');
        $membership->delete();
        Access::flush();
        Audit::log($request->user(), 'membership.remove', $membership, ['role' => $membership->role], $membership->club_id);

        return back()->with('success', 'سُحب الدور.');
    }

    public function toggleActive(Request $request, User $user)
    {
        $this->admin($request);
        abort_if($user->id === $request->user()->id, 422);
        $user->update(['is_active' => ! $user->is_active]);
        Audit::log($request->user(), 'user.toggle', $user, ['active' => $user->is_active]);

        return back();
    }

    public function linkGuardian(Request $request)
    {
        $this->admin($request);
        $d = $request->validate(['guardian_email' => 'required|email|exists:users,email', 'minor_email' => 'required|email|exists:users,email']);
        $g = User::where('email', $d['guardian_email'])->first();
        $m = User::where('email', $d['minor_email'])->first();
        GuardianLink::updateOrCreate(['guardian_id' => $g->id, 'minor_id' => $m->id], ['status' => 'verified', 'verified_at' => now()]);
        Membership::firstOrCreate(['user_id' => $g->id, 'club_id' => null, 'role' => Role::GUARDIAN], ['status' => 'active']);
        Access::flush();
        Audit::log($request->user(), 'guardian.link', $m, ['guardian' => $g->id]);

        return back()->with('success', 'رُبط ولي الأمر بالقاصر (موثقًا).');
    }

    // ---- منشئ النماذج ----
    public function forms(Request $request)
    {
        $this->meth($request);

        return Inertia::render('Admin/Forms', ['forms' => Form::with('currentVersion')->get()->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'key' => $f->key, 'club_id' => $f->club_id,
            'version' => $f->currentVersion?->version, 'has_draft' => $f->versions()->where('status', 'draft')->exists()]), 'clubs' => Club::get(['id', 'name'])]);
    }

    public function createForm(Request $request)
    {
        $this->meth($request);
        $d = $request->validate(['name' => 'required|string|max:160', 'key' => 'required|alpha_dash|max:48', 'club_id' => 'nullable|exists:clubs,id']);
        $f = Form::create(['name' => strip_tags($d['name']), 'key' => $d['key'], 'club_id' => $d['club_id'] ?? null]);
        FormVersion::create(['form_id' => $f->id, 'version' => 1, 'status' => 'draft', 'schema' => ['sections' => []]]);
        Audit::log($request->user(), 'form.create', $f);

        return redirect()->route('admin.forms.edit', $f->id);
    }

    public function editForm(Request $request, Form $form, FormEngine $fe)
    {
        $this->meth($request);
        $draft = $form->versions()->where('status', 'draft')->latest('version')->first() ?? $form->currentVersion;

        return Inertia::render('Admin/FormBuilder', [
            'form' => ['id' => $form->id, 'name' => $form->name, 'current_version' => $form->currentVersion?->version],
            'draft' => ['id' => $draft->id, 'version' => $draft->version, 'status' => $draft->status, 'schema' => $draft->schema],
            'types' => FormEngine::TYPES, 'consent_types' => FormEngine::CONSENT_TYPES, 'errors_now' => $fe->validateSchema($draft->schema),
        ]);
    }

    public function saveFormDraft(Request $request, Form $form, FormEngine $fe)
    {
        $this->meth($request);
        $d = $request->validate(['schema' => 'required|array', 'schema.sections' => 'required|array|max:20']);
        $draft = $form->versions()->where('status', 'draft')->first();
        if (! $draft) { // تعديل نسخة منشورة ينشئ مسودة جديدة ولا يمس المنشورة
            $draft = FormVersion::create(['form_id' => $form->id, 'version' => ($form->versions()->max('version') ?? 0) + 1, 'status' => 'draft', 'schema' => $form->currentVersion->schema]);
        }
        $draft->update(['schema' => $d['schema']]);

        return back()->with('success', 'حُفظت المسودة.')->with('schema_errors', $fe->validateSchema($d['schema']));
    }

    public function publishForm(Request $request, Form $form, FormEngine $fe)
    {
        $this->meth($request);
        $draft = $form->versions()->where('status', 'draft')->firstOrFail();
        $errors = $fe->validateSchema($draft->schema);
        if ($errors || empty($draft->schema['sections'])) {
            return back()->with('error', 'لا يمكن النشر: '.implode(' | ', $errors ?: ['النموذج بلا أقسام']));
        }
        DB::transaction(function () use ($form, $draft, $request) {
            $form->versions()->where('status', 'published')->update(['status' => 'archived']);
            $draft->update(['status' => 'published', 'published_at' => now(), 'published_by' => $request->user()->id]);
            $form->update(['current_version_id' => $draft->id]);
        });
        Audit::log($request->user(), 'form.publish', $draft, ['version' => $draft->version]);

        return back()->with('success', 'نُشرت النسخة '.$draft->version.' وأُرشفت السابقة. سجلات المسجلين السابقين لم تتغير.');
    }

    // ---- المسارات ----
    public function tracks(Request $request)
    {
        $this->meth($request);

        return Inertia::render('Admin/Tracks', ['tracks' => Track::with('currentVersion')->get()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'audience' => $t->audience, 'version' => $t->currentVersion?->version,
            'has_draft' => $t->versions()->where('status', 'draft')->exists()])]);
    }

    public function editTrack(Request $request, Track $track, TrackEngine $te)
    {
        $this->meth($request);
        $draft = $te->createDraft($track);
        $draft->load('stages.requirements', 'stages.prerequisites');

        return Inertia::render('Admin/TrackEditor', [
            'track' => ['id' => $track->id, 'name' => $track->name, 'current_version' => $track->currentVersion?->version],
            'draft' => ['id' => $draft->id, 'version' => $draft->version, 'config' => $draft->config, 'stages' => $draft->stages->map(fn ($s) => ['id' => $s->id, 'position' => $s->position, 'key' => $s->key, 'name' => $s->name, 'description' => $s->description, 'due_days' => $s->due_days,
                'prerequisites' => $s->prerequisites->pluck('id'), 'requirements' => $s->requirements->map(fn ($r) => $r->only('id', 'type', 'ref_key', 'title', 'required', 'params'))])],
            'errors_now' => $te->validateVersion($draft), 'types' => TrackEngine::REQ_TYPES, 'impact' => $track->current_version_id ? $te->migrationPreview($draft) : null,
        ]);
    }

    public function saveStages(Request $request, TrackVersion $version, TrackEngine $te)
    {
        $this->meth($request);
        abort_unless($version->status === 'draft', 422, 'النسخة المنشورة لا تُعدَّل؛ أنشئ مسودة جديدة.');
        $d = $request->validate([
            'config' => 'nullable|array', 'stages' => 'required|array|max:30', 'stages.*.key' => 'required|alpha_dash|max:48', 'stages.*.name' => 'required|string|max:160',
            'stages.*.description' => 'nullable|string|max:600', 'stages.*.due_days' => 'nullable|integer|min:1|max:365', 'stages.*.prerequisite_keys' => 'nullable|array',
            'stages.*.requirements' => 'required|array|min:1|max:30', 'stages.*.requirements.*.type' => 'required|in:'.implode(',', TrackEngine::REQ_TYPES),
            'stages.*.requirements.*.ref_key' => 'nullable|string|max:64', 'stages.*.requirements.*.title' => 'required|string|max:200', 'stages.*.requirements.*.required' => 'boolean',
            'stages.*.requirements.*.params' => 'nullable|array',
        ]);
        DB::transaction(function () use ($version, $d) {
            $version->update(['config' => $d['config'] ?? $version->config]);
            $version->stages()->delete();
            $map = [];
            foreach ($d['stages'] as $i => $s) {
                $st = Stage::create(['track_version_id' => $version->id, 'position' => $i + 1, 'key' => $s['key'], 'name' => strip_tags($s['name']), 'description' => isset($s['description']) ? strip_tags($s['description']) : null, 'due_days' => $s['due_days'] ?? null]);
                $map[$s['key']] = $st->id;
                foreach ($s['requirements'] as $j => $r) {
                    StageRequirement::create(['stage_id' => $st->id, 'type' => $r['type'], 'ref_key' => $r['ref_key'] ?? null, 'title' => strip_tags($r['title']), 'required' => $r['required'] ?? true, 'params' => $r['params'] ?? null, 'position' => $j + 1]);
                }
            }
            foreach ($d['stages'] as $s) {
                foreach ($s['prerequisite_keys'] ?? [] as $pk) {
                    if (isset($map[$pk])) {
                        DB::table('stage_prerequisites')->insert(['stage_id' => $map[$s['key']], 'requires_stage_id' => $map[$pk]]);
                    }
                }
            }
        });

        return back()->with('success', 'حُفظت المراحل.')->with('schema_errors', $te->validateVersion($version->refresh()));
    }

    public function publishTrack(Request $request, TrackVersion $version, TrackEngine $te)
    {
        $this->meth($request);
        try {
            $te->publish($version, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        Audit::log($request->user(), 'track.publish', $version, ['version' => $version->version]);

        return back()->with('success', 'نُشرت النسخة. سجلات الملتحقين الحاليين بقيت على نسخها؛ استخدم الترحيل بعد مراجعة الأثر.');
    }

    public function migrateTrack(Request $request, TrackVersion $version, TrackEngine $te)
    {
        $this->meth($request);
        abort_unless($version->status === 'published', 422);
        $request->validate(['confirm' => 'accepted']);
        $n = $te->migrate($version, $request->user());

        return back()->with('success', "رُحّل {$n} تسجيلًا بعد تأكيد الأثر.");
    }

    // ---- الأدوات ----
    public function instruments(Request $request)
    {
        $this->meth($request);

        return Inertia::render('Admin/Instruments', ['instruments' => Instrument::with('currentVersion')->get()->map(fn ($i) => [
            'id' => $i->id, 'key' => $i->key, 'name' => $i->name, 'kind' => InstrumentService::KIND_LABELS[$i->kind], 'official' => $i->is_official,
            'version' => $i->currentVersion?->version, 'versions' => $i->versions()->orderByDesc('version')->get(['id', 'version', 'status', 'is_synthetic', 'approved_by'])]),
            'kinds' => collect(InstrumentService::KIND_LABELS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values()]);
    }

    public function createInstrument(Request $request)
    {
        $this->meth($request);
        $d = $request->validate(['key' => 'required|alpha_dash|max:48|unique:instruments,key', 'name' => 'required|string|max:200', 'kind' => 'required|in:external,licensed,local_exploratory', 'source_note' => 'nullable|string|max:800', 'rights_note' => 'nullable|string|max:800']);
        $i = Instrument::create(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d) + ['is_official' => false]);
        if ($i->kind !== 'external') {
            InstrumentVersion::create(['instrument_id' => $i->id, 'version' => 1, 'status' => 'draft', 'dimensions' => [], 'scoring_key' => null, 'rules' => ['min_answered_ratio' => 1.0, 'tie_policy' => 'report_tie']]);
        }
        Audit::log($request->user(), 'instrument.create', $i);

        return back()->with('success', 'أُنشئت الأداة.');
    }

    public function editVersion(Request $request, InstrumentVersion $version)
    {
        $this->meth($request);
        $version->load('items', 'instrument');

        return Inertia::render('Admin/InstrumentVersion', [
            'instrument' => $version->instrument->only('id', 'key', 'name', 'kind', 'is_official', 'source_note', 'rights_note'),
            'version' => ['id' => $version->id, 'version' => $version->version, 'status' => $version->status, 'is_synthetic' => $version->is_synthetic, 'approved' => (bool) $version->approved_by,
                'dimensions' => $version->dimensions, 'scoring_key' => $version->scoring_key, 'rules' => $version->rules,
                'items' => $version->items->map(fn ($i) => $i->only('position', 'text', 'dimension', 'reverse', 'options'))],
            'can_approve' => Access::hasGlobal($request->user(), [Role::PLATFORM_ADMIN, Role::METHODOLOGY]), 'demo' => config('makamin.demo_mode'),
        ]);
    }

    public function saveVersion(Request $request, InstrumentVersion $version)
    {
        $this->meth($request);
        abort_unless(in_array($version->status, ['draft', 'in_review'], true), 422, 'النسخة المنشورة لا تُعدَّل؛ أنشئ نسخة جديدة.');
        $d = $request->validate([
            'dimensions' => 'required|array|min:1', 'dimensions.*.key' => 'required|alpha_dash|max:32', 'dimensions.*.label' => 'required|string|max:120',
            'scoring_key' => 'required|array', 'rules' => 'required|array', 'is_synthetic' => 'boolean',
            'items' => 'required|array|min:1|max:300', 'items.*.position' => 'required|integer|min:1', 'items.*.text' => 'required|string|max:600',
            'items.*.dimension' => 'nullable|string|max:32', 'items.*.reverse' => 'boolean', 'items.*.options' => 'required|array|min:2', 'items.*.options.*.key' => 'required|string|max:16', 'items.*.options.*.label' => 'required|string|max:300',
        ]);
        DB::transaction(function () use ($version, $d) {
            $version->update(['dimensions' => $d['dimensions'], 'scoring_key' => $d['scoring_key'], 'rules' => $d['rules'], 'is_synthetic' => $d['is_synthetic'] ?? false, 'status' => 'draft', 'approved_by' => null]);
            $version->items()->delete();
            foreach ($d['items'] as $it) {
                InstrumentItem::create(['instrument_version_id' => $version->id, 'position' => $it['position'], 'text' => strip_tags($it['text']), 'dimension' => $it['dimension'] ?? null, 'reverse' => $it['reverse'] ?? false, 'options' => $it['options']]);
            }
        });
        Audit::log($request->user(), 'instrument.save', $version);

        return back()->with('success', 'حُفظت النسخة (وأُلغي الاعتماد السابق).');
    }

    public function approveVersion(Request $request, InstrumentVersion $version, InstrumentService $svc)
    {
        $this->meth($request);
        $svc->approve($version, $request->user());

        return back()->with('success', 'اعتمد مسؤول المنهجية النسخة.');
    }

    public function publishVersion(Request $request, InstrumentVersion $version, InstrumentService $svc)
    {
        $this->meth($request);
        try {
            $svc->publish($version, $request->user());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'نُشرت النسخة.');
    }

    public function newVersion(Request $request, Instrument $instrument)
    {
        $this->meth($request);
        $src = $instrument->currentVersion ?? $instrument->versions()->latest('version')->first();
        $v = InstrumentVersion::create(['instrument_id' => $instrument->id, 'version' => ($instrument->versions()->max('version') ?? 0) + 1, 'status' => 'draft', 'is_synthetic' => $src?->is_synthetic ?? false,
            'dimensions' => $src?->dimensions ?? [], 'scoring_key' => $src?->scoring_key, 'rules' => $src?->rules ?? []]);
        foreach ($src?->items ?? [] as $i) {
            InstrumentItem::create(['instrument_version_id' => $v->id] + $i->only('position', 'text', 'dimension', 'reverse', 'options'));
        }

        return redirect()->route('admin.instruments.version', $v->id);
    }

    public function setOfficial(Request $request, Instrument $instrument)
    {
        $this->admin($request);
        $want = $request->boolean('official');
        if ($want) {
            abort_unless($instrument->kind === 'licensed' && filled($instrument->rights_note) && $instrument->currentVersion?->approved_by && ! $instrument->currentVersion->is_synthetic, 422, 'لا يوسم رسميًا إلا مقياس مرخص موثق الحقوق معتمد غير مصطنع.');
        }
        $instrument->update(['is_official' => $want]);
        Audit::log($request->user(), 'instrument.official', $instrument, ['official' => $want]);

        return back();
    }

    // ---- الشهادات ----
    public function certificates(Request $request)
    {
        $this->meth($request);

        return Inertia::render('Admin/Certificates', ['certificates' => Certificate::with('user:id,name')->latest('issued_at')->paginate(30)->through(fn ($c) => [
            'id' => $c->id, 'code' => $c->code, 'name' => $c->display_name, 'title' => $c->snapshot['title'], 'status' => $c->status, 'issued_at' => $c->issued_at->toDateString(), 'revoke_reason' => $c->revoke_reason])]);
    }

    public function revokeCertificate(Request $request, Certificate $certificate, CertificateService $svc)
    {
        $this->meth($request);
        $d = $request->validate(['reason' => 'required|string|min:5|max:300']);
        $svc->revoke($certificate, $d['reason'], $request->user());

        return back()->with('success', 'سُحبت الشهادة بسببها المسجل.');
    }

    public function reissueCertificate(Request $request, Certificate $certificate, CertificateService $svc)
    {
        $this->meth($request);
        $d = $request->validate(['name' => 'required|string|min:3|max:160']);
        $svc->reissueWithName($certificate, strip_tags($d['name']), $request->user());

        return back()->with('success', 'أُعيد الإصدار بالاسم الصحيح وسُحبت القديمة.');
    }

    // ---- مشاركات المسابقات ----
    public function entries(Request $request)
    {
        $this->meth($request);

        return Inertia::render('Admin/Entries', ['entries' => CompetitionEntry::with(['user:id,name', 'challenge.competition:id,title'])->where('status', 'pending')->latest()->get()->map(fn ($e) => [
            'id' => $e->id, 'user' => $e->user->name, 'competition' => $e->challenge->competition->title, 'challenge' => $e->challenge->title, 'points' => $e->challenge->points, 'evidence' => $e->evidence]),
            'badges' => \App\Models\Badge::get(['id', 'name']), 'users' => User::orderBy('name')->limit(300)->get(['id', 'name'])]);
    }

    public function reviewEntry(Request $request, CompetitionEntry $entry, PointService $points)
    {
        $this->meth($request);
        $d = $request->validate(['status' => 'required|in:approved,rejected']);
        $entry->update(['status' => $d['status']]);
        if ($d['status'] === 'approved') {
            $points->award($entry->user, $entry->challenge->points, 'تحدي: '.$entry->challenge->title, 'entry:'.$entry->id, $entry->challenge->competition_id);
        }
        Audit::log($request->user(), 'entry.review', $entry, $d);

        return back()->with('success', 'سُجلت المراجعة.');
    }

    public function awardBadge(Request $request, PointService $points)
    {
        $this->meth($request);
        $d = $request->validate(['user_id' => 'required|exists:users,id', 'badge_id' => 'required|exists:badges,id', 'basis' => 'required|string|min:5|max:300']);
        $points->badge(User::find($d['user_id']), \App\Models\Badge::find($d['badge_id']), strip_tags($d['basis']), $request->user());

        return back()->with('success', 'مُنحت الشارة على أساس موثق.');
    }

    // ---- المؤشرات والصحة والتدقيق ----
    public function metrics(Request $request, MetricsService $m)
    {
        $this->meth($request);

        return Inertia::render('Admin/Metrics', ['metrics' => $m->compute(null), 'clubs' => Club::get(['id', 'name'])->map(fn ($c) => ['club' => $c->name, 'metrics' => $m->compute($c->id)])]);
    }

    public function health(Request $request)
    {
        abort_unless(Access::hasGlobal($request->user(), [Role::PLATFORM_ADMIN, Role::SUPPORT]), 403);
        $checks = [];
        try {
            DB::select('select 1');
            $checks[] = ['name' => 'اتصال قاعدة البيانات', 'status' => 'ok', 'value' => DB::connection()->getDriverName()];
        } catch (\Throwable $e) {
            $checks[] = ['name' => 'اتصال قاعدة البيانات', 'status' => 'fail', 'value' => 'تعذر الاتصال'];
        }
        $checks[] = ['name' => 'المهام المعلقة (jobs)', 'status' => 'info', 'value' => (string) DB::table('jobs')->count()];
        $failed = \Illuminate\Support\Facades\Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $checks[] = ['name' => 'المهام الفاشلة', 'status' => $failed ? 'warn' : 'ok', 'value' => (string) $failed];
        $tick = cache('makamin.scheduler.last_tick');
        $checks[] = ['name' => 'آخر تشغيل للجدولة', 'status' => $tick ? 'ok' : 'warn', 'value' => $tick ?: 'لم تُشغَّل بعد (يلزم cron أو نقطة /_cron)'];
        $w = is_writable(storage_path('app')) && is_writable(storage_path('logs'));
        $checks[] = ['name' => 'قابلية الكتابة في التخزين', 'status' => $w ? 'ok' : 'fail', 'value' => $w ? 'نعم' : 'لا'];
        $free = @disk_free_space(storage_path());
        $checks[] = ['name' => 'المساحة الحرة على القرص', 'status' => $free && $free > 200 * 1024 * 1024 ? 'ok' : 'warn', 'value' => $free ? round($free / 1048576).' ميغابايت' : 'غير متاحة من المضيف'];
        $files = DB::table('private_files')->count();
        $checks[] = ['name' => 'الملفات الخاصة المسجلة', 'status' => 'info', 'value' => (string) $files];
        $logFile = storage_path('logs/laravel.log');
        $checks[] = ['name' => 'حجم سجل الأخطاء', 'status' => file_exists($logFile) && filesize($logFile) > 5 * 1048576 ? 'warn' : 'ok', 'value' => file_exists($logFile) ? round(filesize($logFile) / 1024).' كيلوبايت' : 'لا يوجد سجل'];
        $bk = glob(storage_path('app/backups/*.zip')) ?: [];
        rsort($bk);
        $checks[] = ['name' => 'آخر نسخة احتياطية', 'status' => $bk ? 'ok' : 'warn', 'value' => $bk ? date('Y-m-d H:i', filemtime($bk[0])) : 'لا توجد نسخ'];
        $checks[] = ['name' => 'مشغل البريد', 'status' => config('mail.default') === 'log' || config('mail.default') === 'array' ? 'warn' : 'ok', 'value' => config('mail.default')];
        $checks[] = ['name' => 'مزود الذكاء الاصطناعي', 'status' => app(AiAssistant::class)->status()['available'] ? 'ok' : 'info', 'value' => app(AiAssistant::class)->status()['available'] ? 'مربوط' : 'غير مربوط'];
        $checks[] = ['name' => 'نسخة PHP', 'status' => 'info', 'value' => PHP_VERSION];

        return Inertia::render('Admin/Health', ['checks' => $checks, 'note' => 'تُعرض القياسات الفعلية المتاحة فقط؛ لا تُعرض أرقام RAM أو CPU لأن المضيف لا يقدمها.']);
    }

    public function audit(Request $request)
    {
        $this->admin($request);

        return Inertia::render('Admin/Audit', ['logs' => AuditLog::with('actor:id,name')->latest('id')->paginate(50)->through(fn ($l) => [
            'id' => $l->id, 'at' => $l->created_at, 'actor' => $l->actor?->name, 'action' => $l->action, 'subject' => $l->subject_type.'#'.$l->subject_id, 'meta' => $l->meta])]);
    }

    public function integrations(Request $request, AiAssistant $ai)
    {
        $this->admin($request);
        $mail = config('mail.default');

        return Inertia::render('Admin/Integrations', ['items' => [
            ['name' => 'أكاديمية 4Talents — نتائج وروابط', 'status' => 'مفعّل (روابط ونتائج مستوردة يدويًا)', 'real' => true],
            ['name' => 'أكاديمية 4Talents — API / تسجيل دخول موحد SSO', 'status' => 'غير متاح: لا توجد وثائق ولا اتفاق. توجد نقطة تكامل جاهزة (Adapter) دون اختلاق واجهات.', 'real' => false],
            ['name' => 'مزود الذكاء الاصطناعي', 'status' => $ai->status()['message'], 'real' => $ai->status()['available']],
            ['name' => 'البريد الإلكتروني', 'status' => "المشغل الحالي: {$mail}".(in_array($mail, ['log', 'array'], true) ? ' — لا يرسل بريدًا حقيقيًا' : ''), 'real' => ! in_array($mail, ['log', 'array'], true)],
            ['name' => 'WhatsApp', 'status' => 'غير مفعّل: يحتاج مزودًا', 'real' => false],
            ['name' => 'SMS', 'status' => 'غير مفعّل: يحتاج مزودًا', 'real' => false],
            ['name' => 'منصات الجمعية ونادينا وإبحار', 'status' => 'لا تكامل حاليًا؛ تُضاف بعد توفر وثائقها', 'real' => false],
        ], 'ai_usage' => \App\Models\AiRequest::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')]);
    }

    public function backups(Request $request)
    {
        $this->admin($request);
        $files = collect(glob(storage_path('app/backups/*.zip')) ?: [])->sortDesc()->map(fn ($f) => ['name' => basename($f), 'size_kb' => round(filesize($f) / 1024), 'at' => date('Y-m-d H:i', filemtime($f))])->values();

        return Inertia::render('Admin/Backups', ['files' => $files]);
    }

    public function runBackup(Request $request, BackupService $svc)
    {
        $this->admin($request);
        $svc->create(storage_path('app/backups'));
        Audit::log($request->user(), 'backup.run');

        return back()->with('success', 'أُنشئت نسخة احتياطية.');
    }
}
