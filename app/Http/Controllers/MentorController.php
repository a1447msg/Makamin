<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Attempt;
use App\Models\DevelopmentPlan;
use App\Models\EvidenceItem;
use App\Models\ImportedResult;
use App\Models\MentorAssignment;
use App\Models\Observation;
use App\Models\Registration;
use App\Models\Report;
use App\Models\TaskSubmission;
use App\Services\ReportBuilder;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** الممارس/المرشد: يرى الحالات المسندة إليه فقط ويسجل الشواهد والتوصيات. */
class MentorController extends Controller
{
    public function __construct(private TrackEngine $tracks)
    {
    }

    private function myCase(Request $request, int $id): Registration
    {
        $reg = Registration::with('user', 'trackVersion.track', 'club')->findOrFail($id);
        abort_unless(Access::isMentorOf($request->user(), $reg), 403, 'هذه الحالة غير مسندة إليك.');

        return $reg;
    }

    public function home(Request $request)
    {
        $ids = MentorAssignment::where('mentor_id', $request->user()->id)->pluck('registration_id');
        $regs = Registration::with('user:id,name', 'club:id,name', 'trackVersion.track:id,name')->whereIn('id', $ids)->get();

        return Inertia::render('Mentor/Home', ['cases' => $regs->map(fn ($r) => [
            'id' => $r->id, 'name' => $r->user->name, 'club' => $r->club->name, 'track' => $r->trackVersion->track->name, 'status_label' => JourneyController::STATUS[$r->status],
            'pending' => ImportedResult::where('user_id', $r->user_id)->where('review_status', 'submitted_by_user')->count() + TaskSubmission::where('user_id', $r->user_id)->where('status', 'submitted')->count()])]);
    }

    public function show(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $uid = $reg->user_id;
        Audit::log($request->user(), 'case.view', $reg, [], $reg->club_id);
        $att = Attempt::with('version.instrument')->where('user_id', $uid)->where('status', 'submitted')->latest()->get();

        return Inertia::render('Mentor/Case', [
            'reg' => ['id' => $reg->id, 'name' => $reg->user->name, 'club' => $reg->club->name, 'track' => $reg->trackVersion->track->name, 'status_label' => JourneyController::STATUS[$reg->status], 'data' => $reg->data],
            'progress' => $this->tracks->progress($reg),
            'results' => ImportedResult::where('user_id', $uid)->with('file')->latest()->get()->map(fn ($r) => $r->only('id', 'source', 'version_label', 'result_text', 'review_status', 'review_note') + ['performed_on' => $r->performed_on?->toDateString(), 'file' => $r->file ? ['name' => $r->file->original_name, 'url' => FileController::tempUrl($r->file)] : null]),
            'attempts' => $att->map(fn ($a) => ['instrument' => $a->version->instrument->name, 'kind' => $a->version->instrument->kind, 'result' => $a->result, 'answers' => $a->answers, 'submitted_at' => $a->submitted_at->toDateString()]),
            'observations' => Observation::where('subject_id', $uid)->latest('observed_on')->get(),
            'evidence' => EvidenceItem::where('user_id', $uid)->latest()->get(),
            'tasks' => TaskSubmission::with('task:id,key,title,criteria', 'file')->where('user_id', $uid)->latest()->get()->map(fn ($s) => ['id' => $s->id, 'task' => $s->task->title, 'criteria' => $s->task->criteria, 'body' => $s->body, 'status' => $s->status, 'feedback' => $s->feedback, 'criteria_result' => $s->criteria_result, 'file' => $s->file ? ['name' => $s->file->original_name, 'url' => FileController::tempUrl($s->file)] : null]),
            'plan' => DevelopmentPlan::where('user_id', $uid)->latest('id')->first(),
            'cards' => \App\Models\ObservationCard::where('subject_id', $uid)->latest('evaluated_on')->get(['id', 'task_title', 'evaluated_on', 'beneficiary_opinion']),
            'report' => Report::where('user_id', $uid)->latest('id')->first(['id', 'status', 'reviewed_at']),
        ]);
    }

    public function reviewResult(Request $request, int $id, ImportedResult $result)
    {
        $reg = $this->myCase($request, $id);
        abort_unless($result->user_id === $reg->user_id, 404);
        $d = $request->validate(['status' => 'required|in:reviewed_by_practitioner,needs_completion', 'note' => 'nullable|string|max:800|required_if:status,needs_completion']);
        $result->update(['review_status' => $d['status'], 'review_note' => $d['note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::log($request->user(), 'result.review', $result, ['status' => $d['status']], $reg->club_id);
        if ($d['status'] === 'reviewed_by_practitioner') {
            $this->tracks->onEvent($reg->user, 'external_result', null, 'imported_result', $result->id);
        }
        AppNotification::create(['user_id' => $reg->user_id, 'title' => 'تمت مراجعة نتيجتك الخارجية', 'body' => 'افتح صفحة النتائج.', 'url' => route('results')]);

        return back()->with('success', 'سُجلت المراجعة.');
    }

    public function addObservation(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $d = $request->validate(['observed_on' => 'required|date|before_or_equal:today', 'context' => 'required|string|max:200', 'task' => 'nullable|string|max:200', 'event_description' => 'required|string|min:20|max:3000',
            'witness' => 'nullable|string|max:200', 'interpretation' => 'nullable|string|max:2000', 'supports' => 'nullable|string|max:2000', 'contradicts' => 'nullable|string|max:2000', 'next_step' => 'nullable|string|max:1000']);
        $o = Observation::create(array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $d) + ['subject_id' => $reg->user_id, 'observer_id' => $request->user()->id, 'kind' => 'practitioner', 'club_id' => $reg->club_id]);
        EvidenceItem::create(['user_id' => $reg->user_id, 'club_id' => $reg->club_id, 'type' => 'practitioner_note', 'title' => mb_substr($d['context'], 0, 80), 'body' => mb_substr($d['event_description'], 0, 400),
            'stance' => filled($d['contradicts'] ?? null) && blank($d['supports'] ?? null) ? 'contradicts' : 'supports', 'source_type' => 'observation', 'source_id' => $o->id, 'created_by' => $request->user()->id]);
        $this->tracks->onEvent($reg->user, 'observation', null, 'observation', $o->id);

        return back()->with('success', 'أُضيفت الملاحظة.');
    }

    public function addEvidence(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $d = $request->validate(['title' => 'required|string|max:160', 'body' => 'required|string|max:1500', 'stance' => 'required|in:supports,contradicts,neutral', 'type' => 'required|in:practitioner_note,performance']);
        EvidenceItem::create(['user_id' => $reg->user_id, 'club_id' => $reg->club_id, 'created_by' => $request->user()->id] + array_map(fn ($v) => strip_tags($v), $d));

        return back()->with('success', 'أُضيف الشاهد.');
    }

    public function reviewTask(Request $request, int $id, TaskSubmission $submission)
    {
        $reg = $this->myCase($request, $id);
        abort_unless($submission->user_id === $reg->user_id, 404);
        $d = $request->validate(['status' => 'required|in:accepted,needs_changes', 'feedback' => 'required|string|min:5|max:1500', 'criteria_result' => 'nullable|array', 'criteria_result.*' => 'boolean']);
        $submission->update(['status' => $d['status'], 'feedback' => strip_tags($d['feedback']), 'criteria_result' => $d['criteria_result'] ?? null, 'evaluator_id' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::log($request->user(), 'task.review', $submission, ['status' => $d['status']], $reg->club_id);
        if ($d['status'] === 'accepted') {
            $this->tracks->onEvent($reg->user, 'task', $submission->task->key, 'task_submission', $submission->id);
            EvidenceItem::create(['user_id' => $reg->user_id, 'club_id' => $reg->club_id, 'type' => 'performance', 'title' => 'مهمة مقبولة: '.$submission->task->title, 'body' => mb_substr($d['feedback'], 0, 400),
                'stance' => 'supports', 'source_type' => 'task_submission', 'source_id' => $submission->id, 'created_by' => $request->user()->id]);
        }
        AppNotification::create(['user_id' => $reg->user_id, 'title' => 'تقييم مهمتك', 'body' => 'افتح المهمة للاطلاع على الملاحظات.', 'url' => route('tasks.show', $submission->task->key)]);

        return back()->with('success', 'سُجل التقييم.');
    }

    public function reviewPlan(Request $request, int $id)
    {
        $reg = $this->myCase($request, $id);
        $plan = DevelopmentPlan::where('user_id', $reg->user_id)->latest('id')->firstOrFail();
        $d = $request->validate(['mentor_review' => 'required|string|min:10|max:1500']);
        $plan->update(['mentor_review' => strip_tags($d['mentor_review']), 'mentor_id' => $request->user()->id, 'status' => 'reviewed']);

        return back()->with('success', 'سُجلت مراجعة الخطة.');
    }

    /** مراجعة موسعة للحالة/التقرير: تكمل متطلب «مراجعة». المراجع الفعلي يُسجَّل باسمه وتاريخه. */
    public function completeReview(Request $request, int $id, ReportBuilder $rb)
    {
        $reg = $this->myCase($request, $id);
        $request->validate(['note' => 'required|string|min:10|max:1500']);
        $report = Report::where('user_id', $reg->user_id)->latest('id')->first() ?? Report::create(['user_id' => $reg->user_id, 'registration_id' => $reg->id, 'snapshot' => $rb->build($reg->user, $reg), 'status' => 'draft']);
        $report->update(['snapshot' => $rb->build($reg->user, $reg), 'status' => 'reviewed', 'reviewer_id' => $request->user()->id, 'reviewed_at' => now()]);
        Audit::log($request->user(), 'report.review', $report, [], $reg->club_id);
        $this->tracks->onEvent($reg->user, 'review', null, 'report', $report->id);
        if ($reg->status === 'awaiting_mentor') {
            $reg->update(['status' => 'in_progress']);
        }

        return back()->with('success', 'اكتملت المراجعة باسمك وتاريخها.');
    }
}
