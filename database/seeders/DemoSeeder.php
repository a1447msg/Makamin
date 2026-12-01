<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\Attempt;
use App\Models\Badge;
use App\Models\CertificateTemplate;
use App\Models\Club;
use App\Models\Cohort;
use App\Models\Competition;
use App\Models\CompetitionChallenge;
use App\Models\Consent;
use App\Models\DevelopmentPlan;
use App\Models\EvidenceItem;
use App\Models\GuardianLink;
use App\Models\ImportedResult;
use App\Models\Instrument;
use App\Models\InstrumentItem;
use App\Models\InstrumentVersion;
use App\Models\MentorAssignment;
use App\Models\Membership;
use App\Models\Observation;
use App\Models\PersonalCard;
use App\Models\Quiz;
use App\Models\Registration;
use App\Models\Report;
use App\Models\RoleCard;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Models\StageRequirement;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Track;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\InstrumentService;
use App\Services\PointService;
use App\Services\QuizService;
use App\Services\ReportBuilder;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * بيئة العرض: «بيانات توضيحية» فقط. لا أشخاص حقيقيون ولا نتيجة ذكاء مختلقة منسوبة لشخص حقيقي.
 * البريد على نطاق .test غير قابل للتوجيه فلا تُرسل رسائل لأي شخص حقيقي.
 */
class DemoSeeder extends Seeder
{
    public string $password = '';

    public function run(): void
    {
        config(['makamin.demo_mode' => true]);
        $this->call(BaselineSeeder::class);
        $this->password = env('MAKAMIN_DEMO_PASSWORD') ?: Str::password(16, true, true, false);
        $assoc = Association::first();
        $abhur = Club::updateOrCreate(['slug' => 'abhur-positive-demo'], ['association_id' => $assoc->id, 'name' => 'نادي أبحر الإيجابي (نموذجي — بيانات توضيحية)', 'city' => 'جدة', 'is_demo' => true, 'status' => 'active']);
        $club2 = Club::updateOrCreate(['slug' => 'second-demo'], ['association_id' => $assoc->id, 'name' => 'نادٍ تجريبي ثانٍ (لاختبار العزل — بيانات توضيحية)', 'city' => 'مدينة تجريبية', 'is_demo' => true, 'status' => 'active']);

        $u = fn (string $key, string $name, array $roles, ?int $clubId = null, array $extra = []) => $this->user($key, $name, $roles, $clubId, $extra);
        $admin = $u('admin', 'مدير المنصة (توضيحي)', [Role::PLATFORM_ADMIN]);
        $u('methodology', 'مسؤول المنهجية (توضيحي)', [Role::METHODOLOGY]);
        $u('editor', 'محرر المحتوى (توضيحي)', [Role::CONTENT_EDITOR]);
        $u('support', 'الدعم التقني (توضيحي)', [Role::SUPPORT]);
        $manager = $u('manager', 'مدير نادي أبحر (توضيحي)', [Role::CLUB_MANAGER], $abhur->id);
        $mentor = $u('mentor', 'مرشد/ممارس (توضيحي)', [Role::PRACTITIONER, Role::EVALUATOR], $abhur->id);
        $u('manager2', 'مدير النادي الثاني (توضيحي)', [Role::CLUB_MANAGER], $club2->id);
        $leader = $u('leader', 'مرشح قائد (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'adult']);
        $team = $u('team', 'عضو فريق تنفيذي (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'adult']);
        $youth = $u('youth', 'مستفيد شاب (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'youth']);
        $minor = $u('minor', 'مستفيد قاصر (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'minor']);
        $guardian = $u('guardian', 'ولي أمر (توضيحي)', [Role::GUARDIAN]);
        $other = $u('beneficiary2', 'مستفيد في النادي الثاني (توضيحي)', [Role::BENEFICIARY], $club2->id, ['age_group' => 'adult']);
        GuardianLink::updateOrCreate(['guardian_id' => $guardian->id, 'minor_id' => $minor->id], ['status' => 'verified', 'verified_at' => now()]);

        $tr = fn ($k) => Track::where('key', $k)->first();
        $form = \App\Models\Form::where('key', 'registration-default')->first();
        $cohorts = [];
        foreach (['leaders' => 'دفعة القادة التجريبية', 'team' => 'دفعة الفريق التنفيذي التجريبية', 'beneficiaries' => 'دفعة المستفيدين التجريبية'] as $k => $n) {
            $cohorts[$k] = Cohort::updateOrCreate(['club_id' => $abhur->id, 'name' => $n], ['track_id' => $tr($k)->id, 'form_id' => $form->id, 'starts_on' => now()->subDays(20)->toDateString(), 'ends_on' => now()->addDays(30)->toDateString(), 'status' => 'open']);
        }
        $c2 = Cohort::updateOrCreate(['club_id' => $club2->id, 'name' => 'دفعة النادي الثاني'], ['track_id' => $tr('beneficiaries')->id, 'form_id' => $form->id, 'status' => 'open']);

        $reg = fn (User $user, Club $club, Cohort $c, string $status, array $data) => Registration::updateOrCreate(['user_id' => $user->id, 'cohort_id' => $c->id], [
            'club_id' => $club->id, 'track_version_id' => $c->track->current_version_id, 'form_version_id' => $form->current_version_id, 'status' => $status,
            'data' => $data, 'submitted_at' => now()->subDays(15), 'decided_by' => $manager->id, 'decided_at' => now()->subDays(14)]);
        $base = fn ($n) => ['full_name' => $n, 'certificate_name' => $n, 'availability' => 'mid', 'goal' => 'أريد فهم قوتي وتجربة دور يخدم ناديي (بيانات توضيحية).'];
        $rLeader = $reg($leader, $abhur, $cohorts['leaders'], 'accepted', $base($leader->name) + ['age_group' => 'adult']);
        $rTeam = $reg($team, $abhur, $cohorts['team'], 'accepted', $base($team->name) + ['age_group' => 'adult']);
        $rYouth = $reg($youth, $abhur, $cohorts['beneficiaries'], 'pending_review', $base($youth->name) + ['age_group' => 'youth']);
        $rMinor = $reg($minor, $abhur, $cohorts['beneficiaries'], 'accepted', $base($minor->name) + ['age_group' => 'minor', 'guardian_note' => 'ولي الأمر موثق في المنصة (توضيحي)']);
        $rOther = $reg($other, $club2, $c2, 'accepted', $base($other->name) + ['age_group' => 'adult']);
        foreach ([$rLeader, $rTeam, $rMinor] as $r) {
            MentorAssignment::firstOrCreate(['registration_id' => $r->id, 'mentor_id' => $mentor->id], ['assigned_by' => $manager->id]);
        }
        foreach ([$leader, $team, $minor, $other] as $p) {
            Consent::updateOrCreate(['user_id' => $p->id, 'type' => 'participation'], ['granted' => true, 'granted_at' => now()]);
        }
        Consent::updateOrCreate(['user_id' => $team->id, 'type' => 'leaderboard'], ['granted' => true, 'granted_at' => now()]);

        $this->instrument();
        $this->competition($team, $minor);
        $this->completedJourney($team, $rTeam, $mentor, $manager, $abhur);
        $this->partialJourney($leader, $rLeader, $mentor);
        Access::flush();
        if (! app()->environment('testing')) {
            $this->writeCredentials();
        }
    }

    private function user(string $key, string $name, array $roles, ?int $clubId, array $extra): User
    {
        $u = User::updateOrCreate(['email' => "{$key}@demo.makamin.test"], ['name' => $name, 'certificate_name' => $name, 'password' => $this->password, 'email_verified_at' => now(), 'is_demo' => true, 'is_active' => true] + $extra);
        foreach ($roles as $r) {
            Membership::firstOrCreate(['user_id' => $u->id, 'club_id' => in_array($r, Role::GLOBAL, true) || $r === Role::GUARDIAN ? null : $clubId, 'role' => $r], ['status' => 'active']);
        }

        return $u;
    }

    /** أداة استكشافية محلية بنموذج تصحيح مصطنع (للعرض فقط) — لا تُنشر في الإنتاج. */
    private function instrument(): void
    {
        $i = Instrument::updateOrCreate(['key' => 'local-explore-demo'], ['name' => 'أداة استكشافية محلية غير معيارية (نموذج تصحيح مصطنع للعرض)', 'kind' => 'local_exploratory', 'is_official' => false, 'audience' => 'بالغون — عرض فقط',
            'source_note' => 'أسئلة تأمل ومواقف من إعداد فريق المنصة. ليست أسئلة 4Ti الأصلية ولا تنتج نتيجة رسمية باسمه.', 'rights_note' => 'محتوى محلي']);
        if ($i->current_version_id) {
            return;
        }
        $dims = [['key' => 'field', 'label' => 'ميل ميداني'], ['key' => 'admin', 'label' => 'ميل إداري'], ['key' => 'motivate', 'label' => 'ميل تحفيزي'], ['key' => 'analysis', 'label' => 'ميل تحليلي']];
        $v = InstrumentVersion::create(['instrument_id' => $i->id, 'version' => 1, 'status' => 'draft', 'is_synthetic' => true, 'dimensions' => $dims, 'rules' => ['min_answered_ratio' => 1.0, 'tie_policy' => 'report_tie', 'retake' => ['allowed' => true, 'cooldown_days' => 7, 'max_attempts' => 3],
            'interpretation' => ['field' => 'تميل إلى التعامل المباشر مع الواقع والفرص (وصف للميل في هذا الإطار التجريبي فقط).', 'admin' => 'تميل إلى التنظيم والمتابعة والدقة (وصف للميل في هذا الإطار التجريبي فقط).',
                'motivate' => 'تميل إلى العلاقات والمعنى والتشجيع (وصف للميل في هذا الإطار التجريبي فقط).', 'analysis' => 'تميل إلى الصورة الكلية والتحليل (وصف للميل في هذا الإطار التجريبي فقط).']]]);
        $scenes = ['عند تغيير مفاجئ في برنامج النادي أفضّل أن…', 'في اجتماع التخطيط أنا غالبًا…', 'عندما يتعثر زميل أميل إلى…', 'حين تُسند إلي مهمة جديدة أبدأ بـ…', 'أكثر ما يمتعني في العمل الجماعي…', 'عند اتخاذ قرار مهم أعتمد على…', 'في الفعاليات الكبيرة أرتاح في…', 'أفضل بيئة لأدائي هي…'];
        $choices = [['field', 'أتصرف فورًا وأتكيف مع الموقف'], ['admin', 'أراجع الخطة وأعيد ترتيب الجدول'], ['motivate', 'أطمئن الفريق وأذكّرهم بالمعنى'], ['analysis', 'أحلل الأسباب وأضع تصورًا بديلًا']];
        $key = ['mode' => 'choice', 'choice' => []];
        foreach ($scenes as $n => $s) {
            $pos = $n + 1;
            $rot = array_merge(array_slice($choices, $n % 4), array_slice($choices, 0, $n % 4));
            InstrumentItem::create(['instrument_version_id' => $v->id, 'position' => $pos, 'text' => $s, 'dimension' => null, 'reverse' => false,
                'options' => collect($rot)->map(fn ($c, $k) => ['key' => 'o'.($k + 1), 'label' => $c[1]])->all()]);
            foreach ($rot as $k => $c) {
                $key['choice'][(string) $pos]['o'.($k + 1)] = [$c[0] => 1];
            }
        }
        $v->update(['scoring_key' => $key]);
        app(InstrumentService::class)->publish($v->refresh(), User::where('email', 'admin@demo.makamin.test')->first());
    }

    private function competition(User $team, User $minor): void
    {
        $c = Competition::updateOrCreate(['title' => 'تحدي الأثر الأسبوعي (توضيحي)'], ['rules' => 'شارك بتحدٍ تطبيقي موثق. النقاط للتحفيز فقط ولا تؤثر في نتيجة المقياس.', 'starts_at' => now()->subDays(3), 'ends_at' => now()->addDays(14), 'max_attempts' => 1, 'leaderboard_enabled' => true, 'status' => 'open']);
        CompetitionChallenge::updateOrCreate(['competition_id' => $c->id, 'title' => 'شاهد من الميدان'], ['description' => 'وثّق موقفًا خدمت فيه فريقك بصورة واضحة.', 'points' => 20, 'requires_evidence_review' => false]);
        CompetitionChallenge::updateOrCreate(['competition_id' => $c->id, 'title' => 'اقتراح تحسين مع دليل'], ['description' => 'اقترح تحسينًا لنشاط وأرفق دليلًا.', 'points' => 30, 'requires_evidence_review' => true]);
        app(PointService::class)->award($team, 20, 'تحدي: شاهد من الميدان (توضيحي)', 'demo:team:1', $c->id);
    }

    /** رحلة كاملة لعضو الفريق عبر الخدمات الفعلية (لا حقن في الجداول). */
    private function completedJourney(User $team, Registration $reg, User $mentor, User $manager, Club $club): void
    {
        $te = app(TrackEngine::class);
        $inst = Instrument::where('key', 'local-explore-demo')->first()->currentVersion;
        $svc = app(InstrumentService::class);
        foreach (['what-we-discover', 'four-areas', 'role-trial'] as $k) {
            \App\Models\UnitProgress::updateOrCreate(['user_id' => $team->id, 'unit_id' => \App\Models\ContentUnit::where('key', $k)->value('id')], ['opened_at' => now(), 'reflection' => 'تأمل توضيحي: لاحظت أنني أنجز بجودة عندما تكون المهمة واضحة ومحددة الزمن.', 'completed_at' => now(), 'unit_version' => 1]);
            $te->onEvent($team, 'lesson', $k);
        }
        $imp = ImportedResult::create(['user_id' => $team->id, 'registration_id' => $reg->id, 'source' => 'نتيجة توضيحية — ليست صادرة عن أي جهة', 'performed_on' => now()->subDays(10)->toDateString(), 'version_label' => 'عرض', 'result_text' => 'بيانات توضيحية لعرض سير المراجعة فقط.',
            'review_status' => 'reviewed_by_practitioner', 'reviewed_by' => $mentor->id, 'reviewed_at' => now()->subDays(9), 'review_note' => 'راجعها الممارس (توضيحي).']);
        $te->onEvent($team, 'external_result', null, 'imported_result', $imp->id);
        $a = $svc->start($team, $inst, $reg);
        $a->update(['answers' => collect(range(1, 8))->mapWithKeys(fn ($n) => [$a->version->items[$n - 1]->id => 'o'.(($n % 4) + 1)])->all()]);
        $svc->submit($a->refresh(), 'seed:attempt:'.$team->id);
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $ans = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all();
        app(QuizService::class)->submit($team, $quiz, $ans, 'seed:quiz:'.$team->id, $reg);
        $sub = TaskSubmission::create(['task_id' => Task::where('key', 'role-trial-plan')->value('id'), 'user_id' => $team->id, 'registration_id' => $reg->id, 'club_id' => $club->id, 'evaluator_id' => $mentor->id,
            'body' => 'خطة توضيحية: مهمة قصيرة لتنسيق جدول الأسبوع بمخرج واحد ومعيار نجاح محدد ومشرف.', 'status' => 'accepted', 'feedback' => 'خطة واضحة (توضيحي).', 'criteria_result' => [true, true, true], 'reviewed_at' => now()->subDays(5)]);
        $te->onEvent($team, 'task', 'role-trial-plan', 'task_submission', $sub->id);
        Observation::create(['subject_id' => $team->id, 'observer_id' => $mentor->id, 'club_id' => $club->id, 'kind' => 'practitioner', 'observed_on' => now()->subDays(6)->toDateString(), 'context' => 'تنسيق فعالية (توضيحي)', 'task' => 'جدولة الفعالية',
            'event_description' => 'رتب الجدول الأسبوعي وتابع التسليمات وأبلغ الفريق بأي تأخير قبل موعده (وصف توضيحي).', 'interpretation' => 'يظهر ميلًا للتنظيم والمتابعة.', 'supports' => 'تكرر في موقفين.', 'contradicts' => null, 'next_step' => 'تجربة دور متابعة التنفيذ.']);
        EvidenceItem::create(['user_id' => $team->id, 'club_id' => $club->id, 'type' => 'practitioner_note', 'title' => 'متابعة الجدول', 'body' => 'رتب وتابع وأبلغ مبكرًا (توضيحي).', 'stance' => 'supports', 'created_by' => $mentor->id]);
        EvidenceItem::create(['user_id' => $team->id, 'club_id' => $club->id, 'type' => 'self_info', 'title' => 'ما يطلبه الآخرون', 'body' => 'يطلب مني زملائي ترتيب المواعيد (توضيحي).', 'stance' => 'supports', 'created_by' => $team->id]);
        $role = RoleCard::where('key', 'role-3')->first();
        $plan = DevelopmentPlan::create(['user_id' => $team->id, 'registration_id' => $reg->id, 'goal' => 'إتقان متابعة التنفيذ الأسبوعي', 'target_role_card_id' => $role->id, 'skills' => ['إدارة الوقت', 'كتابة التقارير الموجزة'], 'readings' => ['مقال عن المتابعة (توضيحي)'], 'relationships' => ['مسؤول البرامج'], 'experts' => ['مرشد النادي'],
            'practice' => 'متابعة جدول فعالية واحدة أسبوعيًا.', 'due_on' => now()->addDays(30)->toDateString(), 'indicator' => 'تسليم 4 تقارير أسبوعية في موعدها', 'status' => 'active', 'mentor_review' => 'خطة مناسبة (توضيحي).', 'mentor_id' => $mentor->id]);
        $te->onEvent($team, 'plan', null, 'plan', $plan->id);
        $te->onEvent($team, 'review', null, 'demo', 1);
        $te->onEvent($team, 'role_trial', null, 'demo', 1);
        PersonalCard::updateOrCreate(['user_id' => $team->id], ['registration_id' => $reg->id, 'content' => ['strengths' => 'التنظيم والمتابعة (توضيحي)', 'evidence' => 'ترتيب جدول فعالية (توضيحي)', 'asked_of_me' => 'ترتيب المواعيد', 'role_to_try' => 'متابعة التنفيذ والجدول الأسبوعي', 'first_step' => 'إعداد جدول الأسبوع القادم']]);
        $trial = RoleTrial::create(['role_card_id' => $role->id, 'user_id' => $team->id, 'club_id' => $club->id, 'registration_id' => $reg->id, 'supervisor_id' => $mentor->id, 'status' => 'in_progress', 'readiness_label' => 'مناسب للتجربة',
            'recommendation' => 'تعددت الأدلة المؤيدة ولا توجد أدلة مخالفة (توضيحي).', 'decision_reason' => 'قرار توضيحي موثق من مدير النادي بعد مراجعة الأدلة.', 'authorized_by' => $manager->id, 'authorized_at' => now()->subDays(3), 'beneficiary_consent_at' => now()->subDays(2),
            'starts_on' => now()->subDays(2)->toDateString(), 'ends_on' => now()->addDays(28)->toDateString(), 'success_criteria' => 'تسليم 4 تقارير أسبوعية في موعدها']);
        foreach ([30, 60, 90] as $d) {
            RoleTrialFollowup::create(['role_trial_id' => $trial->id, 'day' => $d, 'due_on' => now()->subDays(2)->addDays($d)->toDateString()]);
        }
        $report = Report::create(['user_id' => $team->id, 'registration_id' => $reg->id, 'snapshot' => app(ReportBuilder::class)->build($team, $reg), 'status' => 'reviewed', 'reviewer_id' => $mentor->id, 'reviewed_at' => now()->subDays(1)]);
        $te->sync($reg->refresh());
        if ($reg->refresh()->status === 'completed') {
            app(CertificateService::class)->issue($team, CertificateTemplate::where('key', 'discovery')->first(), $reg);
        }
        $reg->update(['status' => 'role_trial']);
    }

    private function partialJourney(User $leader, Registration $reg, User $mentor): void
    {
        $te = app(TrackEngine::class);
        \App\Models\UnitProgress::updateOrCreate(['user_id' => $leader->id, 'unit_id' => \App\Models\ContentUnit::where('key', 'what-we-discover')->value('id')], ['opened_at' => now(), 'reflection' => 'تأمل توضيحي أولي عن موقفين شعرت فيهما بجودة أدائي.', 'completed_at' => now(), 'unit_version' => 1]);
        $te->onEvent($leader, 'lesson', 'what-we-discover');
        ImportedResult::create(['user_id' => $leader->id, 'registration_id' => $reg->id, 'source' => 'نتيجة توضيحية — ليست صادرة عن أي جهة', 'performed_on' => now()->subDays(2)->toDateString(), 'result_text' => 'بيانات توضيحية بانتظار مراجعة الممارس.', 'review_status' => 'submitted_by_user']);
    }

    private function writeCredentials(): void
    {
        $lines = ["بيانات دخول العرض التوضيحي (لا تُنشر)", "كلمة المرور لجميع الحسابات: {$this->password}", ''];
        foreach (User::where('is_demo', true)->orderBy('id')->get(['email', 'name']) as $u) {
            $lines[] = "{$u->email} — {$u->name}";
        }
        $dir = storage_path('app/private');
        @mkdir($dir, 0700, true);
        file_put_contents($dir.'/demo-credentials.txt', implode("\n", $lines)."\n");
        @chmod($dir.'/demo-credentials.txt', 0600);
        $this->command?->info('كتبت بيانات الدخول إلى storage/app/private/demo-credentials.txt');
    }
}
