<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\Attempt;
use App\Models\CertificateTemplate;
use App\Models\Club;
use App\Models\Cohort;
use App\Models\Competition;
use App\Models\CompetitionChallenge;
use App\Models\Consent;
use App\Models\ContentUnit;
use App\Models\DevelopmentPlan;
use App\Models\EvidenceItem;
use App\Models\Form;
use App\Models\GuardianLink;
use App\Models\ImportedResult;
use App\Models\Instrument;
use App\Models\MentorAssignment;
use App\Models\Membership;
use App\Models\Observation;
use App\Models\ObservationCard;
use App\Models\PersonalCard;
use App\Models\Quiz;
use App\Models\Registration;
use App\Models\Report;
use App\Models\RoleCard;
use App\Models\RoleTrial;
use App\Models\RoleTrialFollowup;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Track;
use App\Models\UnitProgress;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\ClubAssessmentService;
use App\Services\CompetitionService;
use App\Services\InstrumentService;
use App\Services\ObservationCardService;
use App\Services\QuizService;
use App\Services\ReportBuilder;
use App\Services\TrackEngine;
use App\Support\Access;
use App\Support\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * بيئة العرض: «بيانات توضيحية» فقط. لا أشخاص حقيقيون ولا نتيجة مختلقة منسوبة لشخص حقيقي.
 * المحتوى والأدوات تأسيسية في BaselineSeeder/ContentSeeder؛ هنا الأشخاص والمحاولات النموذجية فقط.
 * متكرر الأمان: يمكن تشغيله على الموقع الحي دون تكرار.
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
        $abhur = Club::updateOrCreate(['slug' => 'abhur-positive-demo'], ['association_id' => $assoc->id, 'name' => 'نادي أبحر الإيجابي (نموذجي — بيانات توضيحية)', 'city' => 'جدة', 'region' => 'منطقة مكة المكرمة', 'district' => 'أبحر', 'age_group' => 'شباب 15–25', 'target_group' => 'شباب الحي والمتطوعون', 'activity_field' => 'تنمية إيجابية وتطوع وأنشطة ميدانية', 'is_demo' => true, 'status' => 'active']);
        $club2 = Club::updateOrCreate(['slug' => 'second-demo'], ['association_id' => $assoc->id, 'name' => 'نادٍ تجريبي ثانٍ (لاختبار العزل — بيانات توضيحية)', 'city' => 'مدينة تجريبية', 'region' => 'منطقة تجريبية', 'age_group' => 'يافعون 12–17', 'target_group' => 'يافعون', 'activity_field' => 'مهارات وهوايات', 'is_demo' => true, 'status' => 'planned']);

        $u = fn (string $key, string $name, array $roles, ?int $clubId = null, array $extra = []) => $this->user($key, $name, $roles, $clubId, $extra);
        $admin = $u('admin', 'مدير المنصة (توضيحي)', [Role::PLATFORM_ADMIN]);
        $u('methodology', 'مسؤول المنهجية (توضيحي)', [Role::METHODOLOGY]);
        $u('editor', 'محرر المحتوى (توضيحي)', [Role::CONTENT_EDITOR]);
        $u('support', 'الدعم التقني (توضيحي)', [Role::SUPPORT]);
        $manager = $u('manager', 'مدير نادي أبحر (توضيحي)', [Role::CLUB_MANAGER], $abhur->id);
        $mentor = $u('mentor', 'مرشد/ممارس (توضيحي)', [Role::PRACTITIONER, Role::EVALUATOR], $abhur->id);
        $manager2 = $u('manager2', 'مدير النادي الثاني (توضيحي)', [Role::CLUB_MANAGER], $club2->id);
        $leader = $u('leader', 'مرشح قائد (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'adult']);
        $team = $u('team', 'عضو فريق تنفيذي (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'adult']);
        $youth = $u('youth', 'مستفيد شاب (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'youth']);
        $minor = $u('minor', 'مستفيد قاصر (توضيحي)', [Role::BENEFICIARY], $abhur->id, ['age_group' => 'minor']);
        $guardian = $u('guardian', 'ولي أمر (توضيحي)', [Role::GUARDIAN]);
        $other = $u('beneficiary2', 'مستفيد في النادي الثاني (توضيحي)', [Role::BENEFICIARY], $club2->id, ['age_group' => 'adult']);
        $abhur->update(['manager_id' => $manager->id]);
        $club2->update(['manager_id' => $manager2->id]);
        GuardianLink::updateOrCreate(['guardian_id' => $guardian->id, 'minor_id' => $minor->id], ['status' => 'verified', 'verified_at' => now()]);

        $form = Form::where('key', 'registration-default')->first();
        $cohorts = [];
        foreach (['leaders' => 'دفعة القادة التجريبية', 'team' => 'دفعة الفريق التنفيذي التجريبية', 'beneficiaries' => 'دفعة المستفيدين التجريبية'] as $k => $n) {
            $cohorts[$k] = Cohort::updateOrCreate(['club_id' => $abhur->id, 'name' => $n], ['track_id' => Track::where('key', $k)->value('id'), 'form_id' => $form->id, 'starts_on' => now()->subDays(20)->toDateString(), 'ends_on' => now()->addDays(40)->toDateString(), 'status' => 'open']);
        }
        $c2 = Cohort::updateOrCreate(['club_id' => $club2->id, 'name' => 'دفعة النادي الثاني'], ['track_id' => Track::where('key', 'beneficiaries')->value('id'), 'form_id' => $form->id, 'status' => 'open']);

        $reg = fn (User $user, Club $club, Cohort $c, string $status, array $data) => Registration::firstOrCreate(['user_id' => $user->id, 'cohort_id' => $c->id], [
            'club_id' => $club->id, 'track_version_id' => $c->track->current_version_id, 'form_version_id' => $form->current_version_id, 'status' => $status,
            'data' => $data, 'submitted_at' => now()->subDays(15), 'decided_by' => $manager->id, 'decided_at' => now()->subDays(14)]);
        $base = fn ($n) => ['full_name' => $n, 'certificate_name' => $n, 'availability' => 'mid', 'goal' => 'أريد فهم قوتي وتجربة دور يخدم ناديي (بيانات توضيحية).'];
        $rLeader = $reg($leader, $abhur, $cohorts['leaders'], 'accepted', $base($leader->name) + ['age_group' => 'adult']);
        $rTeam = $reg($team, $abhur, $cohorts['team'], 'accepted', $base($team->name) + ['age_group' => 'adult']);
        $reg($youth, $abhur, $cohorts['beneficiaries'], 'pending_review', $base($youth->name) + ['age_group' => 'youth']);
        $rMinor = $reg($minor, $abhur, $cohorts['beneficiaries'], 'accepted', $base($minor->name) + ['age_group' => 'minor', 'guardian_note' => 'ولي الأمر موثق في المنصة (توضيحي)']);
        $reg($other, $club2, $c2, 'accepted', $base($other->name) + ['age_group' => 'adult']);
        foreach ([$rLeader, $rTeam, $rMinor] as $r) {
            MentorAssignment::firstOrCreate(['registration_id' => $r->id, 'mentor_id' => $mentor->id], ['assigned_by' => $manager->id]);
        }
        foreach ([$leader, $team, $minor, $other] as $p) {
            Consent::updateOrCreate(['user_id' => $p->id, 'type' => 'participation'], ['granted' => true, 'granted_at' => now()]);
        }
        Consent::updateOrCreate(['user_id' => $team->id, 'type' => 'leaderboard'], ['granted' => true, 'granted_at' => now()]);

        $this->completedJourney($team, $rTeam->refresh(), $mentor, $manager, $abhur);
        $this->partialJourney($leader, $rLeader->refresh());
        $this->clubNeeds($manager, $abhur);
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

    /** إجابات توضيحية للمؤشر بميل مرتب لكل مجال (بيانات نموذجية لشخص توضيحي). */
    private function interestAnswers($version, array $bias): array
    {
        $out = [];
        foreach ($version->items as $it) {
            $base = $bias[$it->dimension] ?? 3;
            $out[$it->id] = (string) max(1, min(5, $base + (crc32($it->code) % 3) - 1));
        }

        return $out;
    }

    private function interestAttempt(User $user, Registration $reg, array $bias, bool $reflect): void
    {
        $svc = app(InstrumentService::class);
        $inst = Instrument::where('key', 'makamin-interests')->first();
        $v = $inst->currentVersion()->with('items')->first();
        if (Attempt::where('user_id', $user->id)->where('instrument_version_id', $v->id)->where('status', 'submitted')->doesntExist()) {
            $a = $svc->start($user, $v, $reg);
            $a->update(['answers' => $this->interestAnswers($v, $bias)]);
            $svc->submit($a->refresh(), 'seed:interests:'.$user->id);
        }
        if ($reflect) {
            $a = Attempt::where('user_id', $user->id)->where('instrument_version_id', $v->id)->where('status', 'submitted')->latest('id')->first();
            if (count($a->meta['reflections'] ?? []) < 2) {
                $svc->reflect($a, ['support' => 'نسقت جدول فعالية الحي لأربعين مشاركًا وسلمته قبل موعده (موقف توضيحي).', 'try' => 'أرغب في تجربة العمل التحليلي لأني أحب فهم أسباب ضعف الحضور (توضيحي).']);
            }
        }
    }

    private function completeLessons(User $user, array $keys): void
    {
        foreach ($keys as $k) {
            $unit = ContentUnit::where('key', $k)->first();
            UnitProgress::updateOrCreate(['user_id' => $user->id, 'unit_id' => $unit->id], ['opened_at' => now(), 'answer' => ['value' => $unit->comprehension['correct']], 'reflection' => 'تطبيق توضيحي للدرس.', 'completed_at' => now(), 'unit_version' => $unit->version]);
        }
    }

    private function completedJourney(User $team, Registration $reg, User $mentor, User $manager, Club $club): void
    {
        $te = app(TrackEngine::class);
        $this->completeLessons($team, ContentUnit::where('status', 'published')->pluck('key')->all());
        $this->interestAttempt($team, $reg, ['field' => 3, 'org' => 5, 'people' => 3, 'analysis' => 4], true);
        foreach ([['تنسيق فعالية الحي (توضيحي)', 'رتب الجدول الأسبوعي وتابع التسليمات وأبلغ الفريق بأي تأخير قبل موعده (وصف توضيحي).'], ['ترتيب لقاء الشباب (توضيحي)', 'جهز قائمة التسجيل والمكان ووزع المهام على أربعة أعضاء (وصف توضيحي).']] as [$ctx, $ev]) {
            $o = Observation::firstOrCreate(['subject_id' => $team->id, 'observer_id' => $team->id, 'context' => $ctx], ['club_id' => $club->id, 'kind' => 'self', 'observed_on' => now()->subDays(8)->toDateString(), 'event_description' => $ev, 'supports' => 'تكرر في موقفين.']);
            EvidenceItem::firstOrCreate(['user_id' => $team->id, 'source_type' => 'observation', 'source_id' => $o->id], ['club_id' => $club->id, 'type' => 'self_info', 'title' => $ctx, 'body' => $ev, 'stance' => 'supports', 'created_by' => $team->id]);
        }
        EvidenceItem::firstOrCreate(['user_id' => $team->id, 'title' => 'متابعة الجدول'], ['club_id' => $club->id, 'type' => 'practitioner_note', 'body' => 'رتب وتابع وأبلغ مبكرًا (توضيحي).', 'stance' => 'supports', 'created_by' => $mentor->id]);
        // اختبار الإتمام من البنك (سحب متوازن + رمز موقّع) بإجابات صحيحة
        $quizSvc = app(QuizService::class);
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $qs = $quizSvc->draw($quiz);
        $quizSvc->submit($team, $quiz, $qs->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all(), 'seed:quiz:'.$team->id, $reg, $quizSvc->token($quiz, $qs));
        foreach (['small-activity' => 'نفذت نشاط ترتيب لقاء قصير بموافقة المشرف ووثقت النتيجة (توضيحي).', 'role-trial-plan' => 'خطة توضيحية: مهمة قصيرة لتنسيق جدول الأسبوع بمخرج ومعيار نجاح ومشرف.'] as $key => $body) {
            TaskSubmission::firstOrCreate(['task_id' => Task::where('key', $key)->value('id'), 'user_id' => $team->id], ['registration_id' => $reg->id, 'club_id' => $club->id, 'evaluator_id' => $mentor->id, 'body' => $body, 'status' => 'accepted', 'feedback' => 'واضح ومحدد (توضيحي).', 'criteria_result' => [true, true, true], 'reviewed_at' => now()->subDays(5)]);
        }
        $role = RoleCard::where('key', 'role-3')->first();
        if (ObservationCard::where('subject_id', $team->id)->doesntExist()) {
            $v = app(ObservationCardService::class)->version();
            $ratings = [];
            foreach ($v->items as $it) {
                $ratings[$it->id] = in_array($it->position, [2, 8], true) ? ['score' => null, 'evidence' => ''] : ['score' => in_array($it->position, [3, 4, 5, 9], true) ? 4 : 3, 'evidence' => 'شاهد توضيحي: نفذ المهمة المتفق عليها وفق المعيار (بند '.$it->position.').'];
            }
            app(ObservationCardService::class)->create($mentor, $team, ['task_title' => 'تنسيق فعالية الحي (توضيحي)', 'evaluated_on' => now()->subDays(6)->toDateString(), 'ratings' => $ratings, 'role_card_id' => $role->id, 'next_step' => 'تجربة دور متابعة التنفيذ.'], $reg);
        }
        $plan = DevelopmentPlan::firstOrCreate(['user_id' => $team->id, 'goal' => 'إتقان متابعة التنفيذ الأسبوعي'], ['registration_id' => $reg->id, 'target_role_card_id' => $role->id, 'skills' => ['إدارة الوقت', 'كتابة التقارير الموجزة'], 'readings' => ['مقال عن المتابعة (توضيحي)'], 'relationships' => ['مسؤول البرامج'], 'experts' => ['مرشد النادي'],
            'practice' => 'متابعة جدول فعالية واحدة أسبوعيًا.', 'due_on' => now()->addDays(30)->toDateString(), 'indicator' => 'تسليم 4 تقارير أسبوعية في موعدها', 'status' => 'reviewed', 'mentor_review' => 'خطة مناسبة (توضيحي).', 'mentor_id' => $mentor->id]);
        PersonalCard::updateOrCreate(['user_id' => $team->id], ['registration_id' => $reg->id, 'content' => ['strengths' => 'التنظيم والمتابعة (توضيحي)', 'evidence' => 'ترتيب جدول فعالية (توضيحي)', 'asked_of_me' => 'ترتيب المواعيد', 'role_to_try' => 'متابعة التنفيذ والجدول الأسبوعي', 'first_step' => 'إعداد جدول الأسبوع القادم']]);
        $te->sync($reg->refresh());
        $report = Report::where('user_id', $team->id)->where('status', 'reviewed')->first()
            ?? Report::create(['user_id' => $team->id, 'registration_id' => $reg->id, 'snapshot' => app(ReportBuilder::class)->build($team, $reg), 'status' => 'reviewed', 'reviewer_id' => $mentor->id, 'reviewed_at' => now()->subDay()]);
        $trial = RoleTrial::firstOrCreate(['user_id' => $team->id, 'role_card_id' => $role->id], ['club_id' => $club->id, 'registration_id' => $reg->id, 'supervisor_id' => $mentor->id, 'status' => 'in_progress', 'readiness_label' => 'مناسب للتجربة',
            'recommendation' => 'تعددت الأدلة المؤيدة ولا توجد أدلة مخالفة (توضيحي).', 'decision_reason' => 'قرار توضيحي موثق من مدير النادي بعد مراجعة الأدلة.', 'authorized_by' => $manager->id, 'authorized_at' => now()->subDays(3), 'beneficiary_consent_at' => now()->subDays(2),
            'starts_on' => now()->subDays(2)->toDateString(), 'ends_on' => now()->addDays(28)->toDateString(), 'success_criteria' => 'تسليم 4 تقارير أسبوعية في موعدها']);
        foreach ([30, 60, 90] as $d) {
            RoleTrialFollowup::firstOrCreate(['role_trial_id' => $trial->id, 'day' => $d], ['due_on' => now()->subDays(2)->addDays($d)->toDateString()]);
        }
        $te->sync($reg->refresh());
        if (in_array($reg->refresh()->status, ['completed', 'role_trial', 'followup_done'], true)) {
            app(CertificateService::class)->issue($team, CertificateTemplate::where('key', 'discovery')->first(), $reg);
        }
        $reg->update(['status' => 'role_trial']);
        // مشاركة في التحدي بتقييم بالمعيار
        $ch = CompetitionChallenge::where('title', 'تنظيم يصنع فرقًا')->first();
        if ($ch && \App\Models\CompetitionEntry::where('challenge_id', $ch->id)->where('user_id', $team->id)->doesntExist()) {
            $svc = app(CompetitionService::class);
            $entry = $svc->submit($team, $ch, 'أنشأت نموذج جدول أسبوعي واستخدمه ثلاثة أعضاء وسجلوا ملاحظات (وصف توضيحي).', null);
            $svc->review($entry, ['goal' => 2, 'application' => 2, 'reflection' => 1], 'عمل واضح؛ زد التأمل في المرة القادمة (توضيحي).', 'approved', $mentor);
        }
    }

    private function partialJourney(User $leader, Registration $reg): void
    {
        $this->completeLessons($leader, ['welcome']);
        $this->interestAttempt($leader, $reg, ['field' => 4, 'org' => 3, 'people' => 2, 'analysis' => 4], false);
        app(TrackEngine::class)->sync($reg->refresh());
        if (ImportedResult::where('user_id', $leader->id)->doesntExist()) {
            ImportedResult::create(['user_id' => $leader->id, 'registration_id' => $reg->id, 'source' => 'نتيجة توضيحية — ليست صادرة عن أي جهة', 'performed_on' => now()->subDays(2)->toDateString(), 'result_text' => 'بيانات توضيحية بانتظار مراجعة الممارس.', 'review_status' => 'submitted_by_user']);
        }
    }

    private function clubNeeds(User $manager, Club $club): void
    {
        if ($club->assessments()->exists()) {
            return;
        }
        $svc = app(ClubAssessmentService::class);
        $v = $svc->version();
        $vals = ['C1' => 2, 'C2' => 0, 'C3' => 1, 'C4' => 2, 'C5' => 0, 'C6' => 1, 'C7' => 1, 'C8' => 0];
        $answers = $v->items->mapWithKeys(fn ($i) => [$i->id => $vals[$i->code]])->all();
        $a = $svc->submit($manager, $club, $answers, ['establishment' => 'نحتاج شركاء جددًا لتوسيع المشاركة (وصف توضيحي).', 'organization' => 'تأخر بعض التقارير الأسبوعية (وصف توضيحي).', 'communication' => 'ضعف تواصل جزئي مع الأهالي (وصف توضيحي).', 'planning' => 'الأهداف تحتاج توضيحًا طفيفًا (وصف توضيحي).'], now()->subDays(5)->toDateString());
        $svc->createAction($a, 'establishment', 'قائمة بثلاثة شركاء محتملين وزيارة تعريفية', $manager->id, now()->addDays(20)->toDateString());
        $svc->createAction($a, 'organization', 'اعتماد قالب تقرير أسبوعي موحد', $manager->id, now()->addDays(10)->toDateString());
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
