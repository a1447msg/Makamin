<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Badge;
use App\Models\Club;
use App\Models\Cohort;
use App\Models\Competition;
use App\Models\CompetitionChallenge;
use App\Models\CompetitionEntry;
use App\Models\DevelopmentPlan;
use App\Models\Instrument;
use App\Models\InstrumentAssignment;
use App\Models\InstrumentItem;
use App\Models\InstrumentVersion;
use App\Models\MentorAssignment;
use App\Models\PointLedger;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\Report;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Track;
use App\Models\User;
use App\Services\ClubProfileService;
use App\Services\CompetitionService;
use App\Services\InstrumentScorer;
use App\Services\InstrumentService;
use App\Services\PointService;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** إدارة البرنامج التشغيلي: كل ما يخص التشغيل (منفصل عن إدارة الصفحة التسويقية). */
class ProgramController extends Controller
{
    private function ops(Request $r): void
    {
        abort_unless(Access::hasGlobal($r->user(), [Role::PLATFORM_ADMIN, Role::METHODOLOGY]), 403);
    }

    private function table(string $title, ?string $sub, array $columns, $rows, array $filters = [], array $extra = [])
    {
        return Inertia::render('Admin/Table', ['title' => $title, 'sub' => $sub, 'columns' => $columns, 'rows' => $rows, 'filters' => $filters] + $extra);
    }

    // ------------------------------------------------------------ الأندية وتصنيفاتها
    public function clubs(Request $request)
    {
        $this->ops($request);
        $q = Club::with('manager:id,name')->withCount(['cohorts', 'memberships'])
            ->when($request->query('status'), fn ($w, $s) => $w->where('status', $s))
            ->when($request->query('region'), fn ($w, $s) => $w->where('region', 'like', "%{$s}%"))
            ->when($request->query('q'), fn ($w, $s) => $w->where('name', 'like', "%{$s}%"));

        return Inertia::render('Admin/Clubs', [
            'clubs' => $q->orderBy('name')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'region' => $c->region, 'district' => $c->district, 'age_group' => $c->age_group, 'target_group' => $c->target_group, 'activity_field' => $c->activity_field,
                'manager' => $c->manager?->name, 'status' => $c->status, 'status_label' => ClubProfileService::STATUS[$c->status] ?? $c->status, 'cohorts' => $c->cohorts_count, 'members' => $c->memberships_count]),
            'statuses' => ClubProfileService::STATUS, 'filters' => $request->only('status', 'region', 'q'),
            'managers' => User::whereIn('id', \App\Models\Membership::where('role', Role::CLUB_MANAGER)->pluck('user_id'))->get(['id', 'name']),
        ]);
    }

    public function clubShow(Request $request, Club $club, ClubProfileService $svc)
    {
        $this->ops($request);

        return Inertia::render('Admin/ClubPage', ['club' => $club->only('id', 'name', 'slug', 'city', 'region', 'district', 'age_group', 'target_group', 'activity_field', 'status', 'manager_id'), 'sections' => $svc->sections($club), 'statuses' => ClubProfileService::STATUS,
            'managers' => User::whereIn('id', \App\Models\Membership::where('role', Role::CLUB_MANAGER)->where('club_id', $club->id)->pluck('user_id'))->get(['id', 'name'])]);
    }

    public function clubSave(Request $request, ?Club $club = null)
    {
        $this->ops($request);
        $d = $request->validate(['name' => 'required|string|max:160', 'slug' => 'required|alpha_dash|max:80|unique:clubs,slug'.($club ? ','.$club->id : ''), 'city' => 'nullable|string|max:80', 'region' => 'nullable|string|max:80', 'district' => 'nullable|string|max:80',
            'age_group' => 'nullable|string|max:60', 'target_group' => 'nullable|string|max:120', 'activity_field' => 'nullable|string|max:120', 'status' => 'required|in:planned,active,paused,archived', 'manager_id' => 'nullable|exists:users,id']);
        $d = array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d);
        if ($club) {
            $before = $club->only(array_keys($d));
            $club->update($d);
            Audit::log($request->user(), 'club.update', $club, ['before' => $before, 'after' => $d], $club->id);
        } else {
            $club = Club::create($d + ['association_id' => \App\Models\Association::value('id')]);
            Audit::log($request->user(), 'club.create', $club, [], $club->id);
        }

        return redirect()->route('admin.clubs')->with('success', 'حُفظ النادي مع سجل التعديل.');
    }

    // ------------------------------------------------------------ الدفعات والمجموعات
    public function cohorts(Request $request)
    {
        $this->ops($request);
        return Inertia::render('Admin/Cohorts', ['cohorts' => Cohort::with('club:id,name', 'track:id,name')->latest('id')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'club' => $c->club->name, 'club_id' => $c->club_id, 'track' => $c->track->name, 'track_id' => $c->track_id, 'starts_on' => $c->starts_on?->toDateString(), 'ends_on' => $c->ends_on?->toDateString(), 'status' => $c->status,
            'members' => Registration::where('cohort_id', $c->id)->count()]), 'clubs' => Club::get(['id', 'name']), 'tracks' => Track::get(['id', 'name']), 'forms' => \App\Models\Form::get(['id', 'name'])]);
    }

    public function cohortSave(Request $request, ?Cohort $cohort = null)
    {
        $this->ops($request);
        $d = $request->validate(['club_id' => 'required|exists:clubs,id', 'track_id' => 'required|exists:tracks,id', 'form_id' => 'nullable|exists:forms,id', 'name' => 'required|string|max:120', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on', 'status' => 'required|in:open,closed']);
        $d['name'] = strip_tags($d['name']);
        $cohort ? $cohort->update($d) : Cohort::create($d);
        Audit::log($request->user(), $cohort ? 'cohort.update' : 'cohort.create', $cohort, $d, $d['club_id']);

        return back()->with('success', 'حُفظت الدفعة.');
    }

    // ------------------------------------------------------------ المستفيدون والتسجيلات
    public function participants(Request $request, TrackEngine $te)
    {
        $this->ops($request);
        $rows = Registration::with(['user:id,name,email,age_group', 'club:id,name', 'trackVersion.track:id,name', 'cohort:id,name'])
            ->when($request->query('club'), fn ($w, $v) => $w->where('club_id', $v))
            ->when($request->query('track'), fn ($w, $v) => $w->whereHas('trackVersion', fn ($t) => $t->where('track_id', $v)))
            ->when($request->query('status'), fn ($w, $v) => $w->where('status', $v))
            ->when($request->query('q'), fn ($w, $v) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%")))
            ->latest('id')->paginate(25)->withQueryString()->through(function ($r) use ($te) {
                $p = in_array($r->status, ['incomplete', 'pending_review', 'withdrawn'], true) ? null : $te->progress($r);

                return ['id' => $r->id, 'name' => $r->user->name, 'email' => $r->user->email, 'club' => $r->club->name, 'track' => $r->trackVersion->track->name, 'cohort' => $r->cohort?->name,
                    'status' => \App\Http\Controllers\JourneyController::STATUS[$r->status], 'progress' => $p ? $p['percent'].'% ('.$p['done'].'/'.$p['total'].')' : '—',
                    'mentor' => optional(MentorAssignment::with('mentor:id,name')->where('registration_id', $r->id)->first())->mentor?->name ?? '—', 'submitted' => $r->submitted_at?->toDateString()];
            });

        return $this->table('المستفيدون والتسجيلات', 'عرض ملخص التسجيل والتقدم فقط؛ الإجابات الخام والملاحظات الخاصة لا تظهر هنا. قرارات القبول من مدير النادي.', [['key' => 'name', 'label' => 'الاسم'], ['key' => 'club', 'label' => 'النادي'], ['key' => 'track', 'label' => 'المسار'], ['key' => 'cohort', 'label' => 'الدفعة'], ['key' => 'status', 'label' => 'الحالة'], ['key' => 'progress', 'label' => 'التقدم'], ['key' => 'mentor', 'label' => 'المرشد']], $rows, [
            ['name' => 'q', 'label' => 'بحث', 'type' => 'text'], ['name' => 'club', 'label' => 'النادي', 'type' => 'select', 'options' => Club::get(['id', 'name'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->all()],
            ['name' => 'track', 'label' => 'المسار', 'type' => 'select', 'options' => Track::get(['id', 'name'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->all()],
            ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => collect(\App\Http\Controllers\JourneyController::STATUS)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values()->all()]]);
    }

    // ------------------------------------------------------------ المقاييس والاستبانات (بنّاء كامل)
    public function instrumentSave(Request $request, Instrument $instrument)
    {
        $this->ops($request);
        $d = $request->validate(['name' => 'required|string|max:200', 'description' => 'nullable|string|max:2000', 'audience' => 'nullable|string|max:120', 'source_note' => 'nullable|string|max:800', 'rights_note' => 'nullable|string|max:800', 'category' => 'required|in:interest,club_needs,performance,local,external']);
        $instrument->update(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d));
        Audit::log($request->user(), 'instrument.update', $instrument);

        return back()->with('success', 'حُفظت بيانات الأداة.');
    }

    public function assign(Request $request, Instrument $instrument)
    {
        $this->ops($request);
        $d = $request->validate(['track_id' => 'nullable|exists:tracks,id', 'cohort_id' => 'nullable|exists:cohorts,id']);
        abort_if(empty($d['track_id']) && empty($d['cohort_id']), 422, 'اختر مسارًا أو دفعة.');
        InstrumentAssignment::updateOrCreate(['instrument_id' => $instrument->id, 'track_id' => $d['track_id'] ?? null, 'cohort_id' => $d['cohort_id'] ?? null], ['active' => true]);
        Audit::log($request->user(), 'instrument.assign', $instrument, $d);

        return back()->with('success', 'نُشرت الأداة للمسار/الدفعة.');
    }

    public function unassign(Request $request, InstrumentAssignment $assignment)
    {
        $this->ops($request);
        $assignment->update(['active' => false]);

        return back()->with('success', 'أُوقف الإسناد.');
    }

    /** معاينة: يجيب المدير على الأداة ويرى النتيجة كما سيراها المستفيد، دون حفظ أي شيء. */
    public function preview(Request $request, InstrumentVersion $version)
    {
        $this->ops($request);
        $version->load('items', 'instrument');

        return Inertia::render('Admin/InstrumentPreview', ['instrument' => $version->instrument->only('name', 'description'), 'version' => $version->version, 'config' => $version->config, 'items' => $version->items->map(fn ($i) => ['id' => $i->id, 'n' => $i->position, 'text' => $i->text, 'options' => $i->options]), 'rules' => $version->rules]);
    }

    public function previewScore(Request $request, InstrumentVersion $version, InstrumentScorer $scorer)
    {
        $this->ops($request);
        $version->load('items');
        $answers = (array) $request->input('answers', []);
        if ($err = $scorer->validateAnswers($version, $answers)) {
            return response()->json(['errors' => $err], 422);
        }
        $r = $scorer->score($version, $answers);
        $r['dimensions'] = collect($version->dimensions)->pluck('label', 'key');

        return response()->json($r + ['preview' => true]);
    }

    public function responses(Request $request, Instrument $instrument)
    {
        $this->ops($request);
        $vids = $instrument->versions()->pluck('id');
        $rows = Attempt::with(['user:id,name', 'version:id,version'])->whereIn('instrument_version_id', $vids)
            ->when($request->query('status'), fn ($w, $v) => $w->where('status', $v))
            ->latest('id')->paginate(25)->withQueryString()->through(fn ($a) => [
                'id' => $a->id, 'name' => $a->user->name, 'version' => 'v'.$a->version->version, 'status' => $a->status === 'submitted' ? 'مثبّتة' : 'قيد الإجابة', 'answered' => count($a->answers ?? []).' إجابة',
                'result' => $a->status === 'submitted' ? collect($a->result['means'] ?? [] ?: ($a->result['scores'] ?? []))->map(fn ($v, $k) => ($a->key_snapshot['dimensions'] ? collect($a->key_snapshot['dimensions'])->firstWhere('key', $k)['label'] ?? $k : $k).': '.$v)->implode(' · ') : '—',
                'reflection' => count($a->meta['reflections'] ?? []) >= 2 ? 'مكتمل' : 'ناقص', 'review' => $a->review_status === 'reviewed' ? 'روجعت' : 'لم تراجع', 'at' => $a->submitted_at?->toDateString()]);

        return $this->table('إجابات: '.$instrument->name, 'متابعة المحاولات ومراجعة النتائج. المراجعة تثبت أن مخولًا اطلع على النتيجة وسجل ملاحظة.', [['key' => 'name', 'label' => 'المشارك'], ['key' => 'version', 'label' => 'النسخة'], ['key' => 'status', 'label' => 'الحالة'], ['key' => 'answered', 'label' => 'الإجابات'], ['key' => 'result', 'label' => 'القراءة (متوسط/مجموع)'], ['key' => 'reflection', 'label' => 'التأمل'], ['key' => 'review', 'label' => 'المراجعة'], ['key' => 'at', 'label' => 'التاريخ']], $rows, [
            ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => [['value' => 'submitted', 'label' => 'مثبّتة'], ['value' => 'in_progress', 'label' => 'قيد الإجابة']]]], ['back' => route('admin.instruments'), 'row_action' => ['label' => 'اعتماد المراجعة', 'url' => '/admin/attempts/{id}/review', 'note' => true]]);
    }

    public function reviewAttempt(Request $request, Attempt $attempt, InstrumentService $svc)
    {
        $this->ops($request);
        $d = $request->validate(['note' => 'nullable|string|max:800']);
        $svc->markReviewed($attempt, $request->user(), $d['note'] ?? null);

        return back()->with('success', 'سُجلت مراجعة النتيجة.');
    }

    // ------------------------------------------------------------ الاختبارات المعرفية: متابعة
    public function quizAttempts(Request $request)
    {
        $this->ops($request);
        $rows = QuizAttempt::with(['user:id,name', 'quiz:id,title'])->latest('id')->paginate(25)->through(fn ($a) => ['name' => $a->user->name, 'quiz' => $a->quiz->title, 'percent' => $a->percent.'%', 'passed' => $a->passed ? 'ناجح' : 'لم ينجح', 'score' => $a->score.'/'.$a->max_score, 'at' => $a->submitted_at->toDateString()]);

        return $this->table('محاولات الاختبارات المعرفية', 'التصحيح على الخادم، وتُحفظ نسخة الأسئلة والمفتاح مع كل محاولة.', [['key' => 'name', 'label' => 'المشارك'], ['key' => 'quiz', 'label' => 'الاختبار'], ['key' => 'score', 'label' => 'الدرجة'], ['key' => 'percent', 'label' => 'النسبة'], ['key' => 'passed', 'label' => 'النتيجة'], ['key' => 'at', 'label' => 'التاريخ']], $rows, [], ['back' => '/admin/r/quizzes']);
    }

    // ------------------------------------------------------------ المسابقات والتحديات
    public function competitions(Request $request, PointService $points)
    {
        $this->ops($request);
        $entries = CompetitionEntry::with(['user:id,name', 'challenge:id,title,rubric,points', 'file'])->whereIn('status', ['pending', 'needs_changes', 'approved'])->latest('id')->limit(100)->get();

        return Inertia::render('Admin/Competitions', [
            'competitions' => Competition::with('challenges')->latest('id')->get()->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'status' => $c->status, 'starts_at' => $c->starts_at?->format('Y-m-d\TH:i'), 'ends_at' => $c->ends_at?->format('Y-m-d\TH:i'), 'max_attempts' => $c->max_attempts, 'tiebreak' => $c->tiebreak, 'leaderboard_enabled' => $c->leaderboard_enabled, 'rules' => $c->rules,
                'challenges' => $c->challenges->map(fn ($x) => $x->only('id', 'title', 'description', 'instructions', 'points', 'rubric')), 'leaderboard' => $points->leaderboard($c->id, $c->tiebreak)]),
            'queue' => $entries->map(fn ($e) => ['id' => $e->id, 'user' => $e->user->name, 'challenge' => $e->challenge->title, 'rubric' => $e->challenge->rubric, 'body' => $e->body, 'file' => $e->file ? ['name' => $e->file->original_name, 'url' => \App\Http\Controllers\FileController::tempUrl($e->file)] : null, 'status' => $e->status, 'score' => $e->score, 'rubric_scores' => $e->rubric_scores, 'feedback' => $e->feedback]),
            'ledger' => PointLedger::with('user:id,name')->latest('id')->limit(15)->get()->map(fn ($l) => ['user' => $l->user->name, 'points' => $l->points, 'reason' => $l->reason, 'at' => $l->created_at->toDateString()]),
            'badges' => Badge::get(['id', 'name']), 'users' => User::orderBy('name')->limit(300)->get(['id', 'name']),
        ]);
    }

    public function competitionSave(Request $request, ?Competition $competition = null)
    {
        $this->ops($request);
        $d = $request->validate(['title' => 'required|string|max:200', 'rules' => 'nullable|string|max:3000', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at', 'max_attempts' => 'required|integer|min:1|max:20', 'tiebreak' => 'required|in:earliest,shared', 'leaderboard_enabled' => 'boolean', 'status' => 'required|in:draft,open,closed']);
        $d['title'] = strip_tags($d['title']);
        $d['rules'] = isset($d['rules']) ? strip_tags($d['rules']) : null;
        $competition ? $competition->update($d) : Competition::create($d);
        Audit::log($request->user(), 'competition.save', $competition);

        return back()->with('success', 'حُفظت المسابقة.');
    }

    public function challengeSave(Request $request, Competition $competition, ?CompetitionChallenge $challenge = null)
    {
        $this->ops($request);
        $d = $request->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:2000', 'instructions' => 'nullable|string|max:2000', 'rubric' => 'required|array|min:1|max:8', 'rubric.*.key' => 'required|alpha_dash|max:24', 'rubric.*.label' => 'required|string|max:120', 'rubric.*.max' => 'required|integer|min:1|max:10']);
        $d['points'] = collect($d['rubric'])->sum('max');
        $d['requires_evidence_review'] = true;
        $d = array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d);
        $challenge ? $challenge->update($d) : CompetitionChallenge::create($d + ['competition_id' => $competition->id]);

        return back()->with('success', 'حُفظ التحدي ومعيار تقييمه.');
    }

    public function entryReview(Request $request, CompetitionEntry $entry, CompetitionService $svc)
    {
        abort_unless(Access::hasGlobal($request->user(), [Role::PLATFORM_ADMIN, Role::METHODOLOGY]) || Access::hasRole($request->user(), [Role::PRACTITIONER, Role::EVALUATOR]), 403);
        $d = $request->validate(['rubric' => 'required|array', 'feedback' => 'required|string|min:5|max:1500', 'decision' => 'required|in:approved,needs_changes']);
        $svc->review($entry, $d['rubric'], $d['feedback'], $d['decision'], $request->user());

        return back()->with('success', 'سُجل التقييم'.($d['decision'] === 'approved' ? ' ومُنحت النقاط.' : ' وطُلب التعديل.'));
    }

    // ------------------------------------------------------------ المهام والتقييمات
    public function tasksQueue(Request $request)
    {
        $this->ops($request);
        $rows = TaskSubmission::with(['task:id,title', 'user:id,name', 'evaluator:id,name'])
            ->when($request->query('status'), fn ($w, $v) => $w->where('status', $v))->latest('id')->paginate(25)->withQueryString()
            ->through(fn ($s) => ['name' => $s->user->name, 'task' => $s->task->title, 'status' => ['submitted' => 'بانتظار التقييم', 'needs_changes' => 'يحتاج تعديلًا', 'accepted' => 'مقبولة'][$s->status], 'evaluator' => $s->evaluator?->name ?? '— غير مسند', 'at' => $s->created_at->toDateString(), 'feedback' => $s->feedback ?: '—']);

        return $this->table('التسليمات والتقييمات', 'تُقيَّم المهام من المرشد/المقيّم المسند بمعايير معلنة. أنشئ المهام وعدّل معاييرها من «المهام».', [['key' => 'name', 'label' => 'المشارك'], ['key' => 'task', 'label' => 'المهمة'], ['key' => 'status', 'label' => 'الحالة'], ['key' => 'evaluator', 'label' => 'المقيّم'], ['key' => 'at', 'label' => 'تاريخ التسليم'], ['key' => 'feedback', 'label' => 'الملاحظات']], $rows, [
            ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => [['value' => 'submitted', 'label' => 'بانتظار التقييم'], ['value' => 'needs_changes', 'label' => 'يحتاج تعديلًا'], ['value' => 'accepted', 'label' => 'مقبولة']]]], ['links' => [['label' => 'تعريف المهام ومعاييرها', 'url' => '/admin/r/tasks']]]);
    }

    // ------------------------------------------------------------ التقارير والنتائج
    public function results(Request $request)
    {
        $this->ops($request);
        $rows = Attempt::with(['user:id,name', 'version.instrument:id,name,category'])->where('status', 'submitted')->latest('submitted_at')->paginate(25)->through(fn ($a) => [
            'id' => $a->id, 'name' => $a->user->name, 'tool' => $a->version->instrument->name, 'at' => $a->submitted_at->toDateString(), 'review' => $a->review_status === 'reviewed' ? 'روجعت' : 'لم تراجع',
            'reflection' => $a->version->instrument->category === 'interest' ? (count($a->meta['reflections'] ?? []) >= 2 ? 'مكتمل' : 'ناقص') : '—']);
        $reports = Report::with('user:id,name')->latest('id')->limit(10)->get()->map(fn ($r) => ['name' => $r->user->name, 'status' => $r->status === 'reviewed' ? 'مراجَع' : 'مسودة', 'at' => $r->updated_at->toDateString()]);

        return $this->table('التقارير والنتائج', 'مراجعة ما أنجزه المشاركون: محاولات الأدوات (مع حالة مراجعتها) وآخر التقارير.', [['key' => 'name', 'label' => 'المشارك'], ['key' => 'tool', 'label' => 'الأداة'], ['key' => 'at', 'label' => 'التاريخ'], ['key' => 'reflection', 'label' => 'التأمل'], ['key' => 'review', 'label' => 'المراجعة']], $rows, [], [
            'row_action' => ['label' => 'اعتماد المراجعة', 'url' => '/admin/attempts/{id}/review', 'note' => true],
            'second' => ['title' => 'آخر التقارير', 'columns' => [['key' => 'name', 'label' => 'المشارك'], ['key' => 'status', 'label' => 'الحالة'], ['key' => 'at', 'label' => 'آخر تحديث']], 'rows' => $reports]]);
    }

    // ------------------------------------------------------------ الخطط والمتابعات
    public function plans(Request $request)
    {
        $this->ops($request);
        $rows = DevelopmentPlan::with(['user:id,name', 'targetRole:id,name'])->latest('id')->paginate(25)->through(fn ($p) => ['name' => $p->user->name, 'goal' => $p->goal, 'role' => $p->targetRole?->name ?? '—', 'due' => $p->due_on?->toDateString() ?? '—', 'status' => ['draft' => 'مسودة', 'active' => 'نشطة', 'reviewed' => 'مراجَعة'][$p->status], 'review' => $p->mentor_review ? 'نعم' : 'لا']);
        $follow = RoleTrialFollowup::with('trial.user:id,name', 'trial.card:id,name')->whereNull('completed_at')->orderBy('due_on')->limit(15)->get()->map(fn ($f) => ['name' => $f->trial->user->name, 'role' => $f->trial->card->name, 'day' => $f->day.' يومًا', 'due' => $f->due_on->toDateString()]);

        return $this->table('الخطط والمتابعات', 'خطط التنمية (30 يومًا) ومتابعات تجارب الأدوار (30/60/90) المستحقة.', [['key' => 'name', 'label' => 'المستفيد'], ['key' => 'goal', 'label' => 'الهدف'], ['key' => 'role', 'label' => 'الدور المستهدف'], ['key' => 'due', 'label' => 'الموعد'], ['key' => 'status', 'label' => 'الحالة'], ['key' => 'review', 'label' => 'مراجعة مرشد']], $rows, [], [
            'second' => ['title' => 'متابعات الأدوار المستحقة', 'columns' => [['key' => 'name', 'label' => 'الشخص'], ['key' => 'role', 'label' => 'الدور'], ['key' => 'day', 'label' => 'المتابعة'], ['key' => 'due', 'label' => 'الاستحقاق']], 'rows' => $follow]]);
    }
}
