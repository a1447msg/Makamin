<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\DevelopmentPlan;
use App\Models\EvidenceItem;
use App\Models\ImportedResult;
use App\Models\Observation;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\RoleTrial;
use App\Models\TaskSubmission;
use App\Models\User;

/**
 * يجمع تقرير «بطاقة مكامن». لا يستكمل أي بيانات ناقصة بالتخمين: الناقص يظهر null ويُعرض «غير متوفر».
 * كل بند يحمل «مصدرًا» يميز: معلومة من المستفيد | ملاحظة ممارس | دليل أداء | مسودة AI.
 */
class ReportBuilder
{
    public const SOURCE_LABELS = [
        'beneficiary' => 'معلومة قدمها المستفيد',
        'practitioner' => 'ملاحظة ممارس',
        'performance' => 'دليل أداء',
        'ai_draft' => 'مسودة صاغها الذكاء الاصطناعي (تحت المراجعة)',
    ];

    public const LIMITS = 'هذا التقرير يلخص أدلة جُمعت داخل المنصة ولا يمثل تشخيصًا نفسيًا ولا اختبار ذكاء عامًا ولا حكمًا نهائيًا على الشخص. الاستنتاجات قابلة للمراجعة عند ظهور أدلة جديدة، والقرار النهائي بشري.';

    public function build(User $user, ?Registration $reg = null): array
    {
        $reg ??= Registration::where('user_id', $user->id)->latest()->first();
        $instruments = [];
        foreach (Attempt::with('version.instrument')->where('user_id', $user->id)->where('status', 'submitted')->get() as $a) {
            $i = $a->version->instrument;
            $instruments[] = [
                'name' => $i->name, 'kind' => InstrumentService::KIND_LABELS[$i->kind] ?? $i->kind, 'official' => (bool) $i->is_official,
                'version' => $a->version->version, 'source' => $i->source_note, 'performed_on' => $a->submitted_at->toDateString(),
                'review_status' => $a->result['needs_review'] ?? false ? 'تحتاج مراجعة' : 'مكتملة',
                'tendencies' => $a->result['top'] ? [$a->result['top']] : ($a->result['tie'] ?? []),
                'scores' => $a->result['scores'] ?? [], 'max_possible' => $a->result['max_possible'] ?? [],
                'origin' => 'local',
            ];
        }
        foreach (ImportedResult::where('user_id', $user->id)->get() as $r) {
            $instruments[] = [
                'name' => $r->source, 'kind' => 'نتيجة خارجية', 'official' => false, 'version' => $r->version_label, 'source' => $r->source,
                'performed_on' => $r->performed_on?->toDateString(),
                'review_status' => match ($r->review_status) {
                    'reviewed_by_practitioner' => 'راجعها الممارس', 'needs_completion' => 'تحتاج استكمالًا', default => 'مقدمة من المستفيد'},
                'tendencies' => null, 'result_text' => $r->result_text, 'origin' => 'imported',
            ];
        }
        $evidence = EvidenceItem::where('user_id', $user->id)->orderBy('created_at')->get()->map(fn ($e) => [
            'title' => $e->title, 'body' => $e->body, 'stance' => $e->stance,
            'source' => match ($e->type) {
                'self_info' => 'beneficiary', 'practitioner_note' => 'practitioner', 'performance' => 'performance', 'ai_draft' => 'ai_draft', default => 'beneficiary'},
        ])->all();
        $observations = Observation::where('subject_id', $user->id)->get()->map(fn ($o) => [
            'date' => $o->observed_on->toDateString(), 'context' => $o->context, 'event' => $o->event_description,
            'supports' => $o->supports, 'contradicts' => $o->contradicts, 'kind' => $o->kind,
        ])->all();
        $proven = TaskSubmission::with('task')->where('user_id', $user->id)->where('status', 'accepted')->get()->map(fn ($s) => $s->task->title)->all();
        $quizzes = QuizAttempt::with('quiz')->where('user_id', $user->id)->where('passed', true)->get()->map(fn ($q) => $q->quiz->title)->unique()->values()->all();
        $plan = DevelopmentPlan::where('user_id', $user->id)->latest()->first();
        $trials = RoleTrial::with('card')->where('user_id', $user->id)->get()->map(fn ($t) => [
            'role' => $t->card->name, 'status' => $t->status, 'readiness' => $t->readiness_label, 'reason' => $t->decision_reason,
        ])->all();
        $reviewer = $reg ? \App\Models\MentorAssignment::where('registration_id', $reg->id)->with('mentor')->first() : null;

        return [
            'person' => ['name' => $user->name, 'certificate_name' => $user->certificate_name, 'age_group' => $user->age_group],
            'track' => $reg ? ['name' => $reg->trackVersion->track->name, 'version' => $reg->trackVersion->version, 'status' => $reg->status] : null,
            'instruments' => $instruments,
            'tendency_note' => 'الميول أعلاه كما تصفها الأداة المذكورة فقط وليست قدرة مؤكدة.',
            'evidence_supporting' => array_values(array_filter($evidence, fn ($e) => $e['stance'] !== 'contradicts')),
            'evidence_contradicting' => array_values(array_filter($evidence, fn ($e) => $e['stance'] === 'contradicts')),
            'observations' => $observations,
            'proven_skills' => array_values(array_unique(array_merge($proven, $quizzes))),
            'skills_to_develop' => $plan?->skills,
            'preferences' => $reg?->data['environment'] ?? null,
            'role_suggestions' => $trials,
            'plan_30_days' => $plan ? ['goal' => $plan->goal, 'practice' => $plan->practice, 'due_on' => $plan->due_on?->toDateString(), 'indicator' => $plan->indicator] : null,
            'reviewer' => $reviewer ? ['name' => $reviewer->mentor->name] : null,
            'limits' => self::LIMITS,
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
