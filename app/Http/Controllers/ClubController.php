<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Attempt;
use App\Models\Club;
use App\Models\Cohort;
use App\Models\Consent;
use App\Models\Invitation;
use App\Models\MentorAssignment;
use App\Models\Membership;
use App\Models\Registration;
use App\Models\RequirementExemption;
use App\Models\RoleCard;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Models\StageRequirement;
use App\Models\TeamMap;
use App\Models\Track;
use App\Models\User;
use App\Services\AutomationEngine;
use App\Services\MetricsService;
use App\Services\RoleReadiness;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** لوحة النادي: التسجيلات، الدفعات، التقدم، المرشدون، المراجعات، خريطة الأدوار، المتابعة، التقارير. */
class ClubController extends Controller
{
    public function __construct(private TrackEngine $tracks)
    {
    }

    /** النادي الذي يديره المستخدم (مع احترام اختيار النادي لمدير المنصة). */
    private function club(Request $request): Club
    {
        $u = $request->user();
        $id = Access::isAdmin($u) ? ($request->query('club') ?? session('club_id') ?? Club::value('id')) : (Access::clubIds($u, Role::CLUB_MANAGER)[0] ?? null);
        abort_unless($id && Access::manages($u, (int) $id), 403);
        session(['club_id' => (int) $id]);

        return Club::findOrFail($id);
    }

    public function home(Request $request, MetricsService $metrics)
    {
        $club = $this->club($request);
        $byStatus = Registration::where('club_id', $club->id)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return Inertia::render('Club/Home', [
            'club' => ['id' => $club->id, 'name' => $club->name, 'demo' => (bool) $club->is_demo],
            'clubs' => Access::isAdmin($request->user()) ? Club::get(['id', 'name']) : [],
            'by_status' => $byStatus, 'labels' => JourneyController::STATUS,
            'metrics' => $metrics->compute($club->id),
        ]);
    }

    public function registrations(Request $request)
    {
        $club = $this->club($request);
        $rows = Registration::with(['user:id,name,email,age_group', 'cohort:id,name', 'trackVersion.track:id,name'])->where('club_id', $club->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(25)->through(fn ($r) => [
                'id' => $r->id, 'name' => $r->user->name, 'email' => $r->user->email, 'age_group' => $r->user->age_group, 'cohort' => $r->cohort?->name,
                'track' => $r->trackVersion->track->name, 'status' => $r->status, 'status_label' => JourneyController::STATUS[$r->status], 'submitted_at' => $r->submitted_at?->toDateString(),
                'mentor' => optional(MentorAssignment::with('mentor:id,name')->where('registration_id', $r->id)->first())->mentor?->name]);

        return Inertia::render('Club/Registrations', [
            'club' => $club->only('id', 'name'), 'rows' => $rows, 'labels' => JourneyController::STATUS, 'filter' => $request->query('status'),
            'mentors' => User::whereIn('id', Membership::where('club_id', $club->id)->whereIn('role', [Role::PRACTITIONER, Role::EVALUATOR])->pluck('user_id'))->get(['id', 'name']),
        ]);
    }

    public function registration(Request $request, Registration $registration)
    {
        $club = $this->club($request);
        abort_unless((int) $registration->club_id === $club->id, 404);
        $reg = $registration->load('user', 'formVersion', 'trackVersion.track', 'cohort');
        $progress = in_array($reg->status, ['pending_review', 'incomplete'], true) ? null : $this->tracks->progress($reg);

        // مدير النادي يرى بيانات التسجيل والتقدم والملخص فقط؛ لا الإجابات الخام ولا الملاحظات الخاصة.
        return Inertia::render('Club/Registration', [
            'reg' => ['id' => $reg->id, 'status' => $reg->status, 'status_label' => JourneyController::STATUS[$reg->status], 'data' => $reg->data, 'schema' => $reg->formVersion?->schema,
                'name' => $reg->user->name, 'age_group' => $reg->user->age_group, 'track' => $reg->trackVersion->track->name, 'cohort' => $reg->cohort?->name, 'decision_reason' => $reg->decision_reason],
            'progress' => $progress,
            'summary' => ['tool_done' => Attempt::where('user_id', $reg->user_id)->where('status', 'submitted')->exists(), 'note' => 'الإجابات الخام والملاحظات الخاصة لا تظهر لمدير النادي إلا بتصريح من صاحبها أو عبر المرشد المسند.'],
            'mentors' => User::whereIn('id', Membership::where('club_id', $club->id)->whereIn('role', [Role::PRACTITIONER, Role::EVALUATOR])->pluck('user_id'))->get(['id', 'name']),
            'assigned' => MentorAssignment::where('registration_id', $reg->id)->pluck('mentor_id'),
            'requirements' => $progress ? collect($progress['stages'])->flatMap(fn ($s) => collect($s['requirements'])->map(fn ($r) => $r + ['stage' => $s['name']]))->where('required', true)->where('done', false)->values() : [],
        ]);
    }

    public function decide(Request $request, Registration $registration)
    {
        $club = $this->club($request);
        abort_unless((int) $registration->club_id === $club->id, 404);
        $d = $request->validate(['decision' => 'required|in:accept,needs_completion,reject', 'reason' => 'nullable|string|max:300|required_unless:decision,accept']);
        abort_unless(in_array($registration->status, ['pending_review', 'needs_completion'], true), 422, 'لا يمكن البت في هذه الحالة.');
        $status = ['accept' => 'accepted', 'needs_completion' => 'needs_completion', 'reject' => 'withdrawn'][$d['decision']];
        $registration->update(['status' => $status, 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_reason' => $d['reason'] ?? null]);
        Audit::log($request->user(), 'registration.'.$d['decision'], $registration, ['reason' => $d['reason'] ?? null], $club->id);
        AppNotification::create(['user_id' => $registration->user_id, 'title' => $d['decision'] === 'accept' ? 'قُبل التحاقك' : 'تحديث على تسجيلك', 'body' => $d['decision'] === 'accept' ? 'ابدأ رحلتك من صفحة رحلتي.' : 'افتح رحلتي للاطلاع على التفاصيل.', 'url' => route('journey')]);
        if ($d['decision'] === 'accept') {
            app(AutomationEngine::class)->dispatch('registration.accepted', $registration->user, ['club_id' => $club->id, 'registration_id' => $registration->id, 'track_key' => $registration->trackVersion->track->key]);
        }

        return back()->with('success', 'سُجل القرار.');
    }

    public function assignMentor(Request $request, Registration $registration)
    {
        $club = $this->club($request);
        abort_unless((int) $registration->club_id === $club->id, 404);
        $d = $request->validate(['mentor_id' => 'required|integer']);
        // المرشد يجب أن يكون عضوًا فعليًا في هذا النادي بدور ممارس/مقيم (لا يُقبل أي رقم من الطلب)
        abort_unless(Membership::where('club_id', $club->id)->where('user_id', $d['mentor_id'])->whereIn('role', [Role::PRACTITIONER, Role::EVALUATOR])->exists(), 422, 'المرشد ليس من هذا النادي.');
        MentorAssignment::firstOrCreate(['registration_id' => $registration->id, 'mentor_id' => $d['mentor_id']], ['assigned_by' => $request->user()->id]);
        Audit::log($request->user(), 'mentor.assign', $registration, ['mentor_id' => $d['mentor_id']], $club->id);
        AppNotification::create(['user_id' => $d['mentor_id'], 'title' => 'حالة جديدة مسندة إليك', 'body' => 'افتح قائمة حالاتك.', 'url' => route('mentor.home')]);

        return back()->with('success', 'أُسند المرشد.');
    }

    public function exempt(Request $request, Registration $registration)
    {
        $club = $this->club($request);
        abort_unless((int) $registration->club_id === $club->id, 404);
        $d = $request->validate(['requirement_id' => 'required|integer', 'reason' => 'required|string|min:5|max:300']);
        $req = StageRequirement::whereIn('stage_id', $registration->trackVersion->stages()->pluck('id'))->findOrFail($d['requirement_id']);
        RequirementExemption::updateOrCreate(['registration_id' => $registration->id, 'requirement_id' => $req->id], ['reason' => $d['reason'], 'granted_by' => $request->user()->id]);
        Audit::log($request->user(), 'requirement.exempt', $registration, ['requirement' => $req->title, 'reason' => $d['reason']], $club->id);
        $this->tracks->refreshStatus($registration->refresh());

        return back()->with('success', 'سُجل الإعفاء بسببه.');
    }

    // ---- الدفعات والدعوات ----
    public function cohorts(Request $request)
    {
        $club = $this->club($request);

        return Inertia::render('Club/Cohorts', [
            'club' => $club->only('id', 'name'),
            'cohorts' => Cohort::with('track:id,name')->where('club_id', $club->id)->latest('id')->get(),
            'tracks' => Track::get(['id', 'name']), 'forms' => \App\Models\Form::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->get(['id', 'name']),
            'invitations' => Invitation::where('club_id', $club->id)->latest('id')->limit(30)->get(['id', 'cohort_id', 'role', 'uses', 'max_uses', 'expires_at', 'revoked_at']),
        ]);
    }

    public function storeCohort(Request $request)
    {
        $club = $this->club($request);
        $d = $request->validate(['name' => 'required|string|max:120', 'track_id' => 'required|exists:tracks,id', 'form_id' => 'nullable|exists:forms,id', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on']);
        if (! empty($d['form_id'])) {
            abort_unless(\App\Models\Form::where('id', $d['form_id'])->where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->exists(), 422);
        }
        $c = Cohort::create($d + ['club_id' => $club->id, 'status' => 'open']);
        Audit::log($request->user(), 'cohort.create', $c, [], $club->id);

        return back()->with('success', 'أُنشئت الدفعة.');
    }

    public function storeInvitation(Request $request)
    {
        $club = $this->club($request);
        $d = $request->validate(['cohort_id' => 'required|integer', 'role' => 'required|in:beneficiary,practitioner,task_evaluator', 'email' => 'nullable|email', 'max_uses' => 'required|integer|min:1|max:500', 'days' => 'required|integer|min:1|max:90']);
        abort_unless(Cohort::where('id', $d['cohort_id'])->where('club_id', $club->id)->exists(), 422);
        $token = Str::random(40);
        $inv = Invitation::create(['token_hash' => hash('sha256', $token), 'club_id' => $club->id, 'cohort_id' => $d['cohort_id'], 'role' => $d['role'], 'email' => $d['email'] ?? null,
            'max_uses' => $d['max_uses'], 'expires_at' => now()->addDays($d['days']), 'created_by' => $request->user()->id]);
        Audit::log($request->user(), 'invitation.create', $inv, ['role' => $d['role']], $club->id);

        return back()->with('success', 'رابط الدعوة (يظهر مرة واحدة): '.route('invite.show', $token));
    }

    public function revokeInvitation(Request $request, Invitation $invitation)
    {
        $club = $this->club($request);
        abort_unless((int) $invitation->club_id === $club->id, 404);
        $invitation->update(['revoked_at' => now()]);

        return back()->with('success', 'أُلغيت الدعوة.');
    }

    // ---- خريطة الأدوار وتجارب الأدوار ----
    public function roles(Request $request, RoleReadiness $rr)
    {
        $club = $this->club($request);
        $cards = RoleCard::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->orderBy('position')->get();
        $trials = RoleTrial::with(['card:id,name', 'user:id,name'])->where('club_id', $club->id)->latest('id')->get();
        $people = Registration::with('user:id,name')->where('club_id', $club->id)->whereIn('status', ['completed', 'in_progress', 'role_trial', 'followup_done', 'accepted'])->get();

        return Inertia::render('Club/Roles', [
            'club' => $club->only('id', 'name'),
            'cards' => $cards->map(fn ($c) => $c->toArray() + ['covered' => $trials->where('role_card_id', $c->id)->whereIn('status', ['in_progress', 'completed'])->isNotEmpty()]),
            'trials' => $trials->map(fn ($t) => ['id' => $t->id, 'role' => $t->card->name, 'person' => $t->user->name, 'status' => $t->status, 'label' => $t->readiness_label, 'reason' => $t->decision_reason,
                'starts_on' => $t->starts_on?->toDateString(), 'ends_on' => $t->ends_on?->toDateString(), 'consent' => (bool) $t->beneficiary_consent_at, 'followups' => $t->followups()->orderBy('day')->get(['id', 'day', 'due_on', 'completed_at', 'criteria_met', 'satisfaction'])]),
            'people' => $people->map(fn ($r) => ['registration_id' => $r->id, 'user_id' => $r->user_id, 'name' => $r->user->name]),
            'club_states' => ['تأسيس واستقطاب', 'تشغيل مستقر يحتاج ضبطًا', 'توتر علاقات', 'حاجة لإعادة بناء الاتجاه ونموذج العمل'],
            'club_state' => $club->settings['states'] ?? [],
        ]);
    }

    /** ملف ترشيح لشخص ودور: حالة وصفية وعوامل، بلا نسبة توافق. */
    public function readiness(Request $request, RoleReadiness $rr)
    {
        $club = $this->club($request);
        $d = $request->validate(['registration_id' => 'required|integer', 'role_card_id' => 'required|integer']);
        $reg = Registration::where('club_id', $club->id)->findOrFail($d['registration_id']);
        $card = RoleCard::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->findOrFail($d['role_card_id']);

        return response()->json($rr->evaluate($reg->user, $card, $reg, ['wish' => $reg->data['wish'] ?? null]));
    }

    public function proposeTrial(Request $request, RoleReadiness $rr)
    {
        $club = $this->club($request);
        $d = $request->validate(['registration_id' => 'required|integer', 'role_card_id' => 'required|integer', 'supervisor_id' => 'nullable|integer',
            'starts_on' => 'required|date|after_or_equal:today', 'ends_on' => 'required|date|after:starts_on', 'success_criteria' => 'required|string|max:400',
            'decision_reason' => 'required|string|min:10|max:600']);
        $reg = Registration::where('club_id', $club->id)->findOrFail($d['registration_id']);
        $card = RoleCard::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->findOrFail($d['role_card_id']);
        if (! empty($d['supervisor_id'])) {
            abort_unless(Membership::where('club_id', $club->id)->where('user_id', $d['supervisor_id'])->exists(), 422);
        }
        $ev = $rr->evaluate($reg->user, $card, $reg);
        // المخول يقرر ويسجل السبب؛ حتى مع «متطلبات غير مكتملة» يبقى القرار البشري موثقًا مع سببه
        $t = RoleTrial::create(['role_card_id' => $card->id, 'user_id' => $reg->user_id, 'club_id' => $club->id, 'registration_id' => $reg->id,
            'supervisor_id' => $d['supervisor_id'] ?? null, 'status' => 'consent_pending', 'readiness_label' => $ev['label'], 'recommendation' => implode(' ', $ev['reasons']),
            'decision_reason' => strip_tags($d['decision_reason']), 'authorized_by' => $request->user()->id, 'authorized_at' => now(),
            'starts_on' => $d['starts_on'], 'ends_on' => $d['ends_on'], 'success_criteria' => strip_tags($d['success_criteria'])]);
        Audit::log($request->user(), 'role_trial.propose', $t, ['label' => $ev['label']], $club->id);
        AppNotification::create(['user_id' => $reg->user_id, 'title' => 'اقتراح تجربة دور', 'body' => 'لديك اقتراح لتجربة دور. افتح تجاربي للموافقة أو الاعتذار.', 'url' => route('trials')]);

        return back()->with('success', 'اقتُرحت التجربة بانتظار موافقة صاحبها.');
    }

    public function followup(Request $request, RoleTrialFollowup $followup)
    {
        $club = $this->club($request);
        $followup->load('trial');
        abort_unless((int) $followup->trial->club_id === $club->id, 404);
        $d = $request->validate(['notes' => 'required|string|max:1500', 'criteria_met' => 'required|boolean', 'satisfaction' => 'nullable|integer|min:1|max:5']);
        $followup->update(['notes' => strip_tags($d['notes']), 'criteria_met' => $d['criteria_met'], 'satisfaction' => $d['satisfaction'] ?? null, 'completed_at' => now()]);
        if ($followup->trial->followups()->whereNull('completed_at')->doesntExist()) {
            Registration::where('id', $followup->trial->registration_id)->update(['status' => 'followup_done']);
        }

        return back()->with('success', 'سُجلت المتابعة.');
    }

    public function closeTrial(Request $request, RoleTrial $trial)
    {
        $club = $this->club($request);
        abort_unless((int) $trial->club_id === $club->id, 404);
        $d = $request->validate(['outcome' => 'required|in:confirmed,adjusted,try_alternative']);
        $trial->update(['status' => 'completed', 'outcome' => $d['outcome']]);
        Audit::log($request->user(), 'role_trial.close', $trial, $d, $club->id);

        return back()->with('success', 'أُغلقت التجربة بنتيجتها.');
    }

    public function clubState(Request $request)
    {
        $club = $this->club($request);
        $d = $request->validate(['states' => 'nullable|array', 'states.*' => 'in:تأسيس واستقطاب,تشغيل مستقر يحتاج ضبطًا,توتر علاقات,حاجة لإعادة بناء الاتجاه ونموذج العمل']);
        $club->update(['settings' => array_merge($club->settings ?? [], ['states' => $d['states'] ?? []])]);

        return back()->with('success', 'حُفظ تحليل حالة النادي (قد تجتمع الحالات).');
    }

    public function teamMap(Request $request)
    {
        $club = $this->club($request);
        $map = TeamMap::firstOrNew(['club_id' => $club->id]);
        $cards = RoleCard::where(fn ($q) => $q->whereNull('club_id')->orWhere('club_id', $club->id))->orderBy('position')->get(['id', 'name']);
        $rows = $map->rows ?? [];
        $assigned = collect($rows)->pluck('role')->filter()->all();

        return Inertia::render('Club/TeamMap', ['club' => $club->only('id', 'name'), 'rows' => $rows, 'uncovered' => $cards->pluck('name')->diff($assigned)->values(),
            'members' => Registration::with('user:id,name')->where('club_id', $club->id)->get()->pluck('user.name')->unique()->values()]);
    }

    public function saveTeamMap(Request $request)
    {
        $club = $this->club($request);
        $d = $request->validate(['rows' => 'required|array|max:60', 'rows.*.member' => 'required|string|max:120', 'rows.*.role' => 'nullable|string|max:160', 'rows.*.evidence' => 'nullable|string|max:400',
            'rows.*.skills' => 'nullable|string|max:300', 'rows.*.time' => 'nullable|string|max:80', 'rows.*.task' => 'nullable|string|max:300', 'rows.*.development' => 'nullable|string|max:300']);
        TeamMap::updateOrCreate(['club_id' => $club->id], ['rows' => array_map(fn ($r) => array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $r), $d['rows'])]);

        return back()->with('success', 'حُفظت خريطة الفريق.');
    }

    // ---- تصنيف النادي واستبانة الاحتياجات ----
    public function profile(Request $request, \App\Services\ClubProfileService $svc)
    {
        $club = $this->club($request);

        return Inertia::render('Club/Profile', ['club' => ['id' => $club->id, 'name' => $club->name, 'status' => $club->status, 'region' => $club->region, 'district' => $club->district, 'age_group' => $club->age_group, 'target_group' => $club->target_group, 'activity_field' => $club->activity_field],
            'sections' => $svc->sections($club), 'statuses' => \App\Services\ClubProfileService::STATUS, 'can_status' => Access::isAdmin($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $club = $this->club($request);
        $rules = ['region' => 'nullable|string|max:80', 'district' => 'nullable|string|max:80', 'age_group' => 'nullable|string|max:60', 'target_group' => 'nullable|string|max:120', 'activity_field' => 'nullable|string|max:120'];
        if (Access::isAdmin($request->user())) {
            $rules['status'] = 'nullable|in:planned,active,paused,archived';
        }
        $d = $request->validate($rules);
        $before = $club->only(array_keys($d));
        $club->update(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d));
        Audit::log($request->user(), 'club.profile', $club, ['before' => $before, 'after' => $d], $club->id);

        return back()->with('success', 'حُدّثت بيانات النادي التعريفية.');
    }

    public function assessments(Request $request, \App\Services\ClubAssessmentService $svc)
    {
        $club = $this->club($request);
        $v = $svc->version();

        return Inertia::render('Club/Assessments', [
            'club' => $club->only('id', 'name'), 'instrument' => ['name' => $v->instrument->name, 'description' => $v->instrument->description, 'instructions' => $v->config['instructions'] ?? '', 'result_note' => $v->config['result_note'] ?? ''],
            'axes' => \App\Services\ClubAssessmentService::AXES,
            'items' => $v->items->map(fn ($i) => ['id' => $i->id, 'code' => $i->code, 'axis' => $i->dimension, 'text' => $i->text]), 'scale' => $v->items->first()->options,
            'history' => \App\Models\ClubAssessment::with('assessor:id,name', 'actions.owner:id,name')->where('club_id', $club->id)->latest('assessed_on')->latest('id')->get()->map(fn ($a) => ['id' => $a->id, 'on' => $a->assessed_on->toDateString(), 'by' => $a->assessor->name, 'status' => $a->status, 'review_note' => $a->review_note,
                'axes' => $a->result, 'priorities' => $svc->priorities($a), 'actions' => $a->actions->map(fn ($x) => ['id' => $x->id, 'axis' => $x->axis, 'title' => $x->title, 'owner' => $x->owner?->name, 'due_on' => $x->due_on?->toDateString(), 'status' => $x->status])]),
            'team' => User::whereIn('id', Membership::where('club_id', $club->id)->pluck('user_id'))->get(['id', 'name']),
        ]);
    }

    public function storeAssessment(Request $request, \App\Services\ClubAssessmentService $svc)
    {
        $club = $this->club($request);
        $d = $request->validate(['answers' => 'required|array', 'notes' => 'nullable|array', 'assessed_on' => 'required|date|before_or_equal:today']);
        try {
            $svc->submit($request->user(), $club, $d['answers'], $d['notes'] ?? [], $d['assessed_on']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'سُجلت استبانة احتياجات النادي وبانتظار مراجعة الأولويات.');
    }

    public function reviewAssessment(Request $request, \App\Models\ClubAssessment $assessment, \App\Services\ClubAssessmentService $svc)
    {
        $club = $this->club($request);
        abort_unless((int) $assessment->club_id === $club->id, 404);
        $d = $request->validate(['note' => 'required|string|min:10|max:1000']);
        $svc->review($assessment, $request->user(), $d['note']);

        return back()->with('success', 'اعتُمدت مراجعة الأولويات.');
    }

    public function storeAction(Request $request, \App\Models\ClubAssessment $assessment, \App\Services\ClubAssessmentService $svc)
    {
        $club = $this->club($request);
        abort_unless((int) $assessment->club_id === $club->id, 404);
        $d = $request->validate(['axis' => 'required|string', 'title' => 'required|string|max:200', 'owner_id' => 'nullable|integer', 'due_on' => 'nullable|date|after_or_equal:today']);
        if (! empty($d['owner_id'])) {
            abort_unless(Membership::where('club_id', $club->id)->where('user_id', $d['owner_id'])->exists(), 422);
        }
        $svc->createAction($assessment, $d['axis'], $d['title'], $d['owner_id'] ?? null, $d['due_on'] ?? null);

        return back()->with('success', 'أُنشئت مهمة معالجة.');
    }

    public function updateAction(Request $request, \App\Models\ClubAction $action)
    {
        $club = $this->club($request);
        abort_unless((int) $action->club_id === $club->id, 404);
        $d = $request->validate(['status' => 'required|in:open,doing,done']);
        $action->update($d);

        return back();
    }
}
