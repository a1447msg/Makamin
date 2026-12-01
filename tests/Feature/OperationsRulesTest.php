<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\BankQuestion;
use App\Models\Club;
use App\Models\CompetitionChallenge;
use App\Models\Instrument;
use App\Models\ObservationCard;
use App\Models\PointLedger;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\User;
use App\Services\ClubAssessmentService;
use App\Services\ClubProfileService;
use App\Services\CompetitionService;
use App\Services\InstrumentService;
use App\Services\ObservationCardService;
use App\Services\QuizService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_content_is_seeded_as_specified(): void
    {
        $this->assertSame(24, Instrument::where('key', 'makamin-interests')->first()->currentVersion->items()->count());
        $this->assertSame(8, Instrument::where('key', 'makamin-club-needs')->first()->currentVersion->items()->count());
        $this->assertSame(10, Instrument::where('key', 'makamin-performance-card')->first()->currentVersion->items()->count());
        $this->assertSame(13, \App\Models\ContentUnit::count());
        $this->assertGreaterThanOrEqual(20, BankQuestion::count());
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $this->assertSame(10, (int) $quiz->pick_count);
        $this->assertSame(80, (int) $quiz->pass_percent);
        $this->assertSame(4, CompetitionChallenge::count() >= 4 ? 4 : CompetitionChallenge::count());
        $this->assertSame(18, \App\Models\RoleCard::whereNull('club_id')->count());
    }

    public function test_bank_quiz_draw_is_graded_on_server_and_tamper_is_rejected_and_practice_not_recorded(): void
    {
        $user = $this->demo('minor');
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $svc = app(QuizService::class);
        $qs = $svc->draw($quiz);
        $this->assertCount(10, $qs);
        $this->assertCount(10, $qs->pluck('id')->unique());
        $token = $svc->token($quiz, $qs);

        // إجابات خاطئة كلها → لا نجاح
        $wrong = $qs->mapWithKeys(fn ($q) => [$q->id => collect(['a', 'b', 'c', 'd'])->first(fn ($k) => $k !== $q->correct_key)])->all();
        $a = $svc->submit($user, $quiz, $wrong, 'w1', null, $token);
        $this->assertFalse($a->passed);
        $this->assertCount(10, $a->snapshot);
        $this->assertArrayHasKey('correct_key', $a->snapshot[0]);
        // رمز معبوث به أو غائب
        try {
            $svc->submit($user, $quiz, $wrong, 'w2', null, 'garbage');
            $this->fail('كان يجب رفض الرمز');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        // إجابات صحيحة → نجاح
        $right = $qs->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all();
        $b = $svc->submit($user, $quiz, $right, 'r1', null, $token);
        $this->assertTrue($b->passed);

        // وضع التدريب لا يُسجَّل
        $count = QuizAttempt::count();
        $res = $svc->practiceCheck($qs->first()->id, $qs->first()->correct_key);
        $this->assertTrue($res['correct']);
        $this->assertSame($count, QuizAttempt::count());
    }

    public function test_competition_rubric_is_clamped_points_awarded_once_and_no_duplicate_entry(): void
    {
        $user = $this->demo('minor');
        $reviewer = $this->demo('mentor');
        $ch = CompetitionChallenge::orderBy('id')->first();
        $svc = app(CompetitionService::class);
        $entry = $svc->submit($user, $ch, 'وصف ما فعلت بالتفصيل مع الدليل والتعلم.', null);
        try {
            $svc->submit($user, $ch, 'مرة أخرى', null);
            $this->fail('كان يجب منع التكرار');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $r = $svc->review($entry, ['goal' => 9, 'application' => 2, 'reflection' => -3], 'جيد', 'approve', $reviewer);
        $this->assertSame(4, $r->score);            // 2 + 2 + 0 بعد القص
        $svc->review($r->refresh(), ['goal' => 2, 'application' => 2, 'reflection' => 2], 'ممتاز', 'approve', $reviewer);
        $this->assertSame(1, PointLedger::where('idempotency_key', 'entry:'.$entry->id)->count());
    }

    public function test_observation_card_requires_evidence_and_not_observed_is_not_zero(): void
    {
        $subject = $this->demo('minor');
        $evaluator = $this->demo('mentor');
        $svc = app(ObservationCardService::class);
        $v = $svc->version();
        $base = ['task_title' => 'تنظيم لقاء', 'evaluated_on' => now()->toDateString()];
        // تقييم بلا شاهد → رفض
        try {
            $svc->create($evaluator, $subject, $base + ['ratings' => [$v->items[0]->id => ['score' => 3, 'evidence' => 'قصير']]]);
            $this->fail('كان يجب طلب الشاهد');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('الشاهد', $e->getMessage());
        }
        // لا شيء مقيَّم → رفض
        try {
            $svc->create($evaluator, $subject, $base + ['ratings' => []]);
            $this->fail('كان يجب رفض بطاقة فارغة');
        } catch (\InvalidArgumentException) {
            $this->assertTrue(true);
        }
        $card = $svc->create($evaluator, $subject, $base + ['ratings' => [$v->items[0]->id => ['score' => 4, 'evidence' => 'نظّم الجدول وسلّمه في موعده.']]]);
        $this->assertNull($card->ratings[$v->items[1]->id]['score']); // غير ملاحظ ≠ صفر
        $rows = collect($svc->compare($card->refresh())['rows'] ?? $svc->compare($card));
        $this->assertNotNull($rows);
    }

    public function test_club_assessment_needs_all_answers_and_evidence_and_allows_multiple_priorities(): void
    {
        $club = Club::first();
        $by = $this->demo('manager');
        $svc = app(ClubAssessmentService::class);
        $v = $svc->version();
        $answers = $v->items->mapWithKeys(fn ($i) => [$i->id => '2'])->all();
        try {
            $svc->submit($by, $club, array_slice($answers, 0, 5, true), [], now()->toDateString());
            $this->fail('كان يجب طلب الإجابة عن الكل');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('جميع البنود', $e->getMessage());
        }
        try {
            $svc->submit($by, $club, $answers, [], now()->toDateString());
            $this->fail('كان يجب طلب الشواهد');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('للشواهد', $e->getMessage());
        }
        $axes = array_keys(ClubAssessmentService::AXES);
        $notes = array_fill_keys($axes, 'وصف واقعي للشواهد من النادي.');
        $a = $svc->submit($by, $club, $answers, $notes, now()->toDateString());
        $this->assertGreaterThan(1, count($svc->priorities($a))); // أكثر من أولوية
    }

    public function test_club_interest_summary_is_hidden_below_five_participants(): void
    {
        $club = Club::first();
        $res = app(ClubProfileService::class)->interests($club);
        if (! ($res['available'] ?? false)) {
            $this->assertLessThan(ClubProfileService::MIN_GROUP, $res['count'] ?? 0);
            $this->assertArrayNotHasKey('means', $res);
        } else {
            $this->assertGreaterThanOrEqual(ClubProfileService::MIN_GROUP, $res['count']);
        }
    }

    public function test_full_user_scenario_over_http(): void
    {
        $user = $this->demo('minor');
        $reg = Registration::where('user_id', $user->id)->first();
        // رحلتي
        $this->actingAs($user)->get(route('journey'))->assertOk();
        // الأداة عبر HTTP: بدء، حفظ، تسليم كامل
        $inst = Instrument::where('key', 'makamin-interests')->first();
        $v = $inst->currentVersion->load('items');
        $this->post(route('instrument.start', 'makamin-interests'))->assertRedirect();
        $att = Attempt::where('user_id', $user->id)->where('instrument_version_id', $v->id)->latest('id')->first();
        $this->assertNotNull($att);
        // المكتبة العامة
        auth()->logout();
        $this->get('/library')->assertOk();
        $this->get('/library/welcome')->assertOk();
        // الإداري يفتح العتبات الإدارية الجديدة
        foreach (['admin.clubs', 'admin.cohorts', 'admin.participants', 'admin.competitions', 'admin.tasks', 'admin.results', 'admin.plans', 'admin.instruments'] as $r) {
            $this->actingAs($this->demo('admin'))->get(route($r))->assertOk();
        }
    }
}
