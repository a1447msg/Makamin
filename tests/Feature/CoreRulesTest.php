<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Club;
use App\Models\Form;
use App\Models\FormVersion;
use App\Models\Instrument;
use App\Models\InstrumentVersion;
use App\Models\PointLedger;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Registration;
use App\Models\StageRequirement;
use App\Models\Track;
use App\Models\TrackVersion;
use App\Services\CertificateService;
use App\Services\FormEngine;
use App\Services\InstrumentScorer;
use App\Services\InstrumentService;
use App\Services\PointService;
use App\Services\QuizService;
use App\Services\TrackEngine;
use Database\Seeders\DemoSeeder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function completeLessons(User $user, array $keys): void
    {
        foreach ($keys as $k) {
            $u = \App\Models\ContentUnit::where('key', $k)->first();
            \App\Models\UnitProgress::updateOrCreate(['user_id' => $user->id, 'unit_id' => $u->id], ['completed_at' => now(), 'answer' => ['value' => $u->comprehension['correct']], 'unit_version' => 1]);
        }
    }

    private function interestAttempt(User $user, Registration $reg, string $value, bool $reflect): void
    {
        $svc = app(InstrumentService::class);
        $v = Instrument::where('key', 'makamin-interests')->first()->currentVersion->load('items');
        $a = $svc->start($user, $v, $reg);
        $a->update(['answers' => $v->items->mapWithKeys(fn ($i) => [$i->id => $value])->all()]);
        $a = $svc->submit($a->refresh(), 'seed-test-'.$user->id);
        $reflect && $svc->reflect($a, ['support' => 'موقف حقيقي من واقعي أيد اهتمامي.', 'try' => 'أرغب بتجربة المجال التحليلي.']);
    }

    // 1 + 2: نموذج متفرع، تحقق على الخادم، حقول مخفية لا تُلزم ولا تُحفظ
    public function test_branching_form_validates_on_server_and_drops_hidden_fields(): void
    {
        $fe = app(FormEngine::class);
        $schema = Form::where('key', 'registration-default')->first()->currentVersion->schema;
        $ctx = ['age_group' => 'adult', 'track' => 'beneficiaries'];
        [$errors] = $fe->validate($schema, ['full_name' => 'س'], $ctx);
        $this->assertArrayHasKey('certificate_name', $errors);
        $this->assertArrayHasKey('consent_participation', $errors);
        // guardian_note مطلوب فقط للقاصر
        [$e2] = $fe->validate($schema, ['age_group' => 'adult'], $ctx);
        $this->assertArrayNotHasKey('guardian_note', $e2);
        [$e3] = $fe->validate($schema, ['age_group' => 'minor'], ['age_group' => 'minor'] + $ctx);
        $this->assertArrayHasKey('guardian_note', $e3);
        // حقل experience يظهر لمسار القادة فقط
        [, $clean] = $fe->validate($schema, ['experience' => 'خبرة', 'age_group' => 'adult'], $ctx, draft: true);
        $this->assertArrayNotHasKey('experience', $clean);
    }

    public function test_form_schema_rejects_logical_cycles_and_bad_keys(): void
    {
        $fe = app(FormEngine::class);
        $bad = ['sections' => [['title' => 'ق', 'fields' => [
            ['key' => 'aa', 'type' => 'text', 'label' => 'أ', 'show_if' => ['field' => 'bb', 'equals' => '1']],
            ['key' => 'bb', 'type' => 'text', 'label' => 'ب', 'show_if' => ['field' => 'aa', 'equals' => '1']],
        ]]]];
        $errs = $fe->validateSchema($bad);
        $this->assertNotEmpty(array_filter($errs, fn ($e) => str_contains($e, 'دورة')));
        $this->assertNotEmpty($fe->validateSchema(['sections' => [['title' => 'ق', 'fields' => [['key' => 'Bad Key', 'type' => 'text', 'label' => 'x']]]]]));
    }

    // 3: تقديم التسجيل لا يقبل تغيير النادي أو الصلاحيات عبر حقول الطلب
    public function test_registration_submit_ignores_club_and_role_fields(): void
    {
        $youth = $this->demo('youth');
        $reg = Registration::where('user_id', $youth->id)->first();
        $reg->update(['status' => 'incomplete']);
        $club2 = Club::where('slug', 'second-demo')->first();
        $before = $reg->club_id;
        $this->actingAs($youth)->post(route('registration.submit'), ['data' => [
            'full_name' => 'م', 'certificate_name' => 'م', 'age_group' => 'youth', 'availability' => 'mid', 'goal' => 'هدف طويل بما يكفي للقبول',
            'consent_participation' => true, 'club_id' => $club2->id, 'role' => 'platform_admin', 'is_demo' => 0],
            'club_id' => $club2->id, 'role' => 'platform_admin'])->assertRedirect();
        $reg->refresh();
        $this->assertSame($before, $reg->club_id);
        $this->assertSame('pending_review', $reg->status);
        $this->assertArrayNotHasKey('club_id', $reg->data);
        $this->assertFalse(\App\Support\Access::hasRole($youth->fresh(), 'platform_admin'));
    }

    public function test_draft_saves_and_restores(): void
    {
        $youth = $this->demo('youth');
        Registration::where('user_id', $youth->id)->update(['status' => 'incomplete', 'draft_data' => null]);
        $this->actingAs($youth)->post(route('registration.draft'), ['data' => ['full_name' => 'مسودة', 'goal' => 'ق']])->assertRedirect();
        $this->actingAs($youth)->get(route('registration'))->assertInertia(fn ($p) => $p->where('data.full_name', 'مسودة'));
    }

    // 4: عزل بين الأندية والأشخاص
    public function test_isolation_between_clubs_and_people(): void
    {
        $other = Registration::where('user_id', $this->demo('beneficiary2')->id)->first();
        // مدير النادي الأول لا يرى تسجيل النادي الثاني
        $this->actingAs($this->demo('manager'))->get(route('club.registration', $other->id))->assertNotFound();
        // المرشد لا يرى حالة غير مسندة إليه
        $this->actingAs($this->demo('mentor'))->get(route('mentor.case', $other->id))->assertForbidden();
        // المستفيد لا يفتح لوحة النادي ولا الإدارة
        $this->actingAs($this->demo('leader'))->get(route('club.home'))->assertForbidden();
        $this->actingAs($this->demo('leader'))->get(route('admin.home'))->assertForbidden();
        // مدير النادي لا يصل لإدارة الموارد العامة
        $this->actingAs($this->demo('manager'))->get(route('admin.home'))->assertForbidden();
        // مدير النادي لا يرى الإجابات الخام
        $mine = Registration::where('user_id', $this->demo('team')->id)->first();
        $this->actingAs($this->demo('manager'))->get(route('club.registration', $mine->id))
            ->assertOk()->assertInertia(fn ($p) => $p->missing('attempts')->missing('observations')->missing('evidence'));
        // مدير النادي لا يسند مرشدًا من نادٍ آخر
        $m2 = $this->demo('manager2');
        $this->actingAs($this->demo('manager'))->post(route('club.mentor', $mine->id), ['mentor_id' => $m2->id])->assertStatus(422);
    }

    public function test_private_files_are_owner_or_assigned_mentor_only(): void
    {
        $team = $this->demo('team');
        $f = \App\Models\PrivateFile::create(['owner_id' => $team->id, 'purpose' => 'attachment', 'path' => 'uploads/x.txt', 'original_name' => 'x.txt', 'mime' => 'text/plain', 'size' => 1]);
        \Illuminate\Support\Facades\Storage::disk('local')->put('uploads/x.txt', 'x');
        $url = \App\Http\Controllers\FileController::tempUrl($f);
        $this->actingAs($this->demo('beneficiary2'))->get($url)->assertForbidden();
        $this->actingAs($this->demo('manager'))->get($url)->assertForbidden();
        $this->actingAs($this->demo('mentor'))->get($url)->assertOk();
        $this->actingAs($team)->get($url)->assertOk();
        $this->actingAs($team)->get(route('files.show', $f->id))->assertForbidden(); // بلا توقيع
    }

    // 5 + 6: نشر نسخة جديدة لا يغير السابق، وفتح المراحل بالشروط الفعلية
    public function test_publishing_new_versions_keeps_past_records(): void
    {
        $form = Form::where('key', 'registration-default')->first();
        $oldId = $form->current_version_id;
        $regBefore = Registration::where('form_version_id', $oldId)->count();
        $new = FormVersion::create(['form_id' => $form->id, 'version' => 2, 'status' => 'draft', 'schema' => ['sections' => [['title' => 'ق', 'fields' => [['key' => 'x1', 'type' => 'text', 'label' => 'س']]]]]]);
        $this->actingAs($this->demo('admin'))->post(route('admin.forms.publish', $form->id))->assertRedirect();
        $this->assertSame($new->id, $form->refresh()->current_version_id);
        $this->assertSame('archived', FormVersion::find($oldId)->status);
        $this->assertSame($regBefore, Registration::where('form_version_id', $oldId)->count());

        $track = Track::where('key', 'team')->first();
        $te = app(TrackEngine::class);
        $oldVer = $track->current_version_id;
        $draft = $te->createDraft($track);
        $te->publish($draft, $this->demo('admin'));
        $this->assertSame($oldVer, Registration::where('user_id', $this->demo('team')->id)->first()->track_version_id);
        $this->assertNotSame($oldVer, $track->refresh()->current_version_id);
        $this->assertEquals(1, $te->migrationPreview($draft)['registrations'] >= 1 ? 1 : 0);
    }

    public function test_stages_open_by_real_requirements_and_catch_up_when_unlocked(): void
    {
        $user = $this->demo('minor');
        $reg = Registration::where('user_id', $user->id)->first();
        $te = app(TrackEngine::class);
        $stage = fn ($key) => collect($te->progress($reg->refresh())['stages'])->firstWhere('key', $key);
        $this->assertFalse($stage('quiz')['unlocked']);
        // نجتاز الاختبار مبكرًا قبل فتح مرحلته
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $qsvc = app(QuizService::class);
        $qs = $qsvc->draw($quiz);
        $qsvc->submit($user, $quiz, $qs->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all(), 'early', $reg, $qsvc->token($quiz, $qs));
        $this->assertFalse(collect($stage('quiz')['requirements'])->firstWhere('type', 'quiz')['done']); // لم يُحتسب: المرحلة مقفلة
        // ثم نكمل المراحل السابقة فتفتح المرحلة ويُحتسب الاختبار تلقائيًا
        $this->completeLessons($user, ['welcome', 'why-strengths', 'aptitude-skill-performance', 'field-interest', 'organizing-interest', 'people-interest', 'analysis-interest', 'integrated-team', 'evidence']);
        $this->interestAttempt($user, $reg, '3', true);
        foreach ([1, 2] as $n) {
            \App\Models\Observation::create(['subject_id' => $user->id, 'observer_id' => $user->id, 'kind' => 'self', 'observed_on' => now()->toDateString(), 'context' => 'سياق '.$n, 'event_description' => 'واقعة موثقة رقم '.$n.' من الميدان.']);
        }
        $te->onEvent($user);
        $this->assertTrue($stage('quiz')['unlocked']);
        $this->assertTrue(collect($stage('quiz')['requirements'])->firstWhere('type', 'quiz')['done']);
    }

    public function test_track_with_prerequisite_cycle_cannot_publish(): void
    {
        $track = Track::where('key', 'beneficiaries')->first();
        $te = app(TrackEngine::class);
        $draft = $te->createDraft($track);
        $a = $draft->stages()->where('key', 'welcome')->first();
        $b = $draft->stages()->where('key', 'interests')->first();
        \Illuminate\Support\Facades\DB::table('stage_prerequisites')->insert(['stage_id' => $a->id, 'requires_stage_id' => $b->id]);
        $this->assertNotEmpty($te->validateVersion($draft));
        $this->expectException(\DomainException::class);
        $te->publish($draft, $this->demo('admin'));
    }

    public function test_interest_scoring_means_are_deterministic_and_incomplete_is_not_zero(): void
    {
        $v = Instrument::where('key', 'makamin-interests')->first()->currentVersion->load('items');
        $sc = app(InstrumentScorer::class);
        $all = $v->items->mapWithKeys(fn ($i) => [$i->id => '4'])->all();
        $r1 = $sc->score($v, $all);
        $this->assertSame($r1, $sc->score($v, $all)); // حتمي
        $this->assertSame('complete', $r1['status']);
        foreach (['field', 'org', 'people', 'analysis'] as $d) {
            $this->assertEquals(24, $r1['scores'][$d]);   // 6 × 4
            $this->assertEquals(4.0, $r1['means'][$d]);   // المتوسط = المجموع ÷ 6
            $this->assertEquals(30, $r1['max_possible'][$d]);
        }
        $this->assertNull($r1['top']);                    // لا نمط قطعي ولا فائز
        $this->assertSame([], $r1['tie']);
        $this->assertSame('mean', $r1['mode']);
        // ناقص: لا يُحتسب صفرًا
        $partial = $v->items->take(5)->mapWithKeys(fn ($i) => [$i->id => '5'])->all();
        $r2 = $sc->score($v, $partial);
        $this->assertSame('insufficient', $r2['status']);
        $this->assertTrue($r2['needs_review']);
        $this->assertArrayNotHasKey('probability', $r1);
        $this->assertArrayNotHasKey('percentile', $r1);
        $this->assertSame([], $sc->validateAnswers($v, $all));
        $this->assertNotEmpty($sc->validateAnswers($v, [$v->items[0]->id => '9']));
        // الإجابات متفاوتة: المتوسط صحيح
        $mixed = $v->items->mapWithKeys(fn ($i) => [$i->id => $i->dimension === 'field' ? '5' : '1'])->all();
        $r3 = $sc->score($v, $mixed);
        $this->assertEquals(5.0, $r3['means']['field']);
        $this->assertEquals(1.0, $r3['means']['org']);
    }

    public function test_submit_requires_complete_answers_and_order_is_shuffled_and_stored(): void
    {
        $user = $this->demo('minor');
        $v = Instrument::where('key', 'makamin-interests')->first()->currentVersion->load('items');
        $svc = app(InstrumentService::class);
        $a = $svc->start($user, $v);
        $order = $a->meta['order'];
        $this->assertCount(24, $order);
        $this->assertNotSame($v->items->pluck('id')->all(), $order); // مخلوط
        $this->assertSame($order, $svc->start($user, $v)->meta['order']); // يثبت عند الاستئناف
        $a->update(['answers' => $v->items->take(10)->mapWithKeys(fn ($i) => [$i->id => '3'])->all()]);
        try {
            $svc->submit($a->refresh(), 'x1');
            $this->fail('كان يجب طلب الاستكمال');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('تبقى 14', $e->getMessage());
        }
        $this->assertSame('in_progress', $a->fresh()->status);
    }

    public function test_demo_attempt_shows_means_without_pattern_label(): void
    {
        $a = Attempt::where('user_id', $this->demo('team')->id)->first();
        $this->assertSame('mean', $a->result['mode']);
        $this->assertNull($a->result['top']);
        $this->assertEqualsWithDelta(4.67, $a->result['means']['org'], 0.01);
    }

    public function test_key_not_exposed_and_old_results_unchanged_after_update(): void
    {
        $minor = $this->demo('minor');
        $reg = Registration::where('user_id', $minor->id)->first();
        $this->actingAs($minor)->post(route('instrument.start', 'makamin-interests'))->assertRedirect();
        $resp = $this->actingAs($minor)->get(route('instrument.show', 'makamin-interests'))->assertOk();
        $resp->assertInertia(fn ($p) => $p->has('items', 24)->has('items.0.id')->has('items.0.n')->has('items.0.text')->missing('items.0.dimension')->missing('items.0.code'));
        $body = $resp->getContent();
        $this->assertStringNotContainsString('scoring_key', $body);
        $this->assertStringNotContainsString('"code"', $body);
        $team = $this->demo('team');
        $attempt = Attempt::where('user_id', $team->id)->first();
        $before = $attempt->result;
        $attempt->version->update(['scoring_key' => ['mode' => 'likert', 'scale_max' => 3]]); // تحديث القواعد
        $this->assertSame($before, $attempt->fresh()->result);
        $this->assertSame(5, $attempt->fresh()->key_snapshot['scoring_key']['scale_max']); // نسخة المفتاح محفوظة مع المحاولة
    }

    public function test_experimental_tool_cannot_be_published_as_official_or_in_production(): void
    {
        $svc = app(InstrumentService::class);
        $i = Instrument::where('key', 'makamin-interests')->first();
        $v2 = InstrumentVersion::create(['instrument_id' => $i->id, 'version' => 9, 'status' => 'draft', 'is_synthetic' => true, 'dimensions' => [['key' => 'a', 'label' => 'a']], 'scoring_key' => ['mode' => 'likert', 'scale_max' => 5], 'rules' => []]);
        \App\Models\InstrumentItem::create(['instrument_version_id' => $v2->id, 'position' => 1, 'text' => 'س', 'dimension' => 'a', 'options' => [['key' => '1', 'label' => 'ا'], ['key' => '2', 'label' => 'ب']]]);
        config(['makamin.demo_mode' => false]);
        try {
            $svc->publish($v2, $this->demo('admin'));
            $this->fail('كان يجب رفض النشر');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('بيئة العرض', $e->getMessage());
        }
        // أداة محلية لا توسم رسمية
        $this->actingAs($this->demo('admin'))->post(route('admin.instruments.official', $i->id), ['official' => 1])->assertStatus(422);
        // مقياس مرخص بلا حقوق/اعتماد لا يُنشر
        $lic = Instrument::create(['key' => 'lic', 'name' => 'مرخص', 'kind' => 'licensed', 'is_official' => false]);
        $lv = InstrumentVersion::create(['instrument_id' => $lic->id, 'version' => 1, 'status' => 'draft', 'is_synthetic' => false, 'dimensions' => [['key' => 'a', 'label' => 'a']], 'scoring_key' => ['mode' => 'likert'], 'rules' => []]);
        \App\Models\InstrumentItem::create(['instrument_version_id' => $lv->id, 'position' => 1, 'text' => 'س', 'dimension' => 'a', 'options' => [['key' => '1', 'label' => '1'], ['key' => '2', 'label' => '2']]]);
        $this->expectException(\DomainException::class);
        $svc->publish($lv, $this->demo('admin'));
    }

    public function test_duplicate_submits_do_not_duplicate_attempts_points_quiz_or_certificates(): void
    {
        $user = $this->demo('minor');
        $svc = app(InstrumentService::class);
        $v = Instrument::where('key', 'makamin-interests')->first()->currentVersion->load('items');
        $a = $svc->start($user, $v);
        $a->update(['answers' => $v->items->mapWithKeys(fn ($i) => [$i->id => '3'])->all()]);
        $one = $svc->submit($a, 'k1');
        $two = $svc->submit($a->refresh(), 'k1');
        $this->assertSame($one->id, $two->id);
        $this->assertSame(1, Attempt::where('user_id', $user->id)->count());

        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $q = app(QuizService::class);
        $qs = $q->draw($quiz);
        $ans = $qs->mapWithKeys(fn ($x) => [$x->id => $x->correct_key])->all();
        $tok = $q->token($quiz, $qs);
        $x = $q->submit($user, $quiz, $ans, 'qk', null, $tok);
        $y = $q->submit($user, $quiz, $ans, 'qk', null, $tok);
        $this->assertSame($x->id, $y->id);
        $this->assertSame(1, QuizAttempt::where('user_id', $user->id)->count());

        $p = app(PointService::class);
        $p->award($user, 10, 'ن', 'dup:1');
        $p->award($user, 10, 'ن', 'dup:1');
        $this->assertSame(1, PointLedger::where('idempotency_key', 'dup:1')->count());

        $team = $this->demo('team');
        $tpl = CertificateTemplate::where('key', 'knowledge')->first();
        $c1 = app(CertificateService::class)->issue($team, $tpl, null);
        $c2 = app(CertificateService::class)->issue($team, $tpl, null);
        $this->assertSame($c1->id, $c2->id);
    }

    // 12: نقاط المسابقة ودرجة المعرفة مستقلتان عن المقياس
    public function test_points_and_quiz_do_not_change_instrument_results(): void
    {
        $team = $this->demo('team');
        $before = Attempt::where('user_id', $team->id)->first()->result;
        app(PointService::class)->award($team, 5000, 'كبيرة', 'big', null);
        $this->assertSame($before, Attempt::where('user_id', $team->id)->first()->fresh()->result);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('attempts', 'points'));
    }

    // 13: لا شهادة قبل الشروط، والسحب والتصحيح والتحقق العام
    public function test_certificate_rules_and_public_verification(): void
    {
        $svc = app(CertificateService::class);
        $leader = $this->demo('leader');
        $tpl = CertificateTemplate::where('key', 'discovery')->first();
        $reg = Registration::where('user_id', $leader->id)->first();
        try {
            $svc->issue($leader, $tpl, $reg);
            $this->fail('كان يجب منع الإصدار قبل تحقق الشروط');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('لم تكتمل', $e->getMessage());
        }
        $this->assertSame(0, Certificate::where('user_id', $leader->id)->count());
    }

    public function test_verification_page_is_limited_and_revocation_corrections_work(): void
    {
        $team = $this->demo('team');
        $c = Certificate::where('user_id', $team->id)->first();
        $resp = $this->get(route('verify.show', $c->code))->assertOk();
        $resp->assertInertia(fn ($p) => $p->where('result.valid', true)->where('result.status_label', 'صالحة')->missing('result.scores')->missing('result.report')->missing('result.answers'));
        $this->assertStringNotContainsString('field', $resp->getContent());
        // الاسم مختصر افتراضيًا
        $this->assertStringNotContainsString($c->display_name, json_encode($this->get(route('verify.show', $c->code))->viewData('page')['props']['result'], JSON_UNESCAPED_UNICODE));
        $svc = app(CertificateService::class);
        $new = $svc->reissueWithName($c, 'الاسم المصحح الكامل', $this->demo('admin'));
        $this->assertSame('revoked', $c->fresh()->status);
        $this->assertSame($c->id, $new->supersedes_id);
        $this->get(route('verify.show', $c->code))->assertInertia(fn ($p) => $p->where('result.valid', false)->where('result.status_label', 'ملغاة'));
        $svc->revoke($new, 'سبب السحب', $this->demo('admin'));
        $this->assertSame('revoked', $new->fresh()->status);
        $this->get(route('verify.show', 'MK-XXXX-XXXX-XXXX-XXXX'))->assertInertia(fn ($p) => $p->where('result', null));
        $this->assertMatchesRegularExpression('/^MK(-[0-9A-Z]{4}){4}$/', $c->code);
    }
}
