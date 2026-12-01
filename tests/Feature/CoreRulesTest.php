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
        $beneficiary = $this->demo('minor');
        $reg = Registration::where('user_id', $beneficiary->id)->first();
        $te = app(TrackEngine::class);
        $this->assertFalse($te->progress($reg)['stages'][2]['unlocked']); // مرحلة الاختبار مقفلة
        // نجتاز الاختبار مبكرًا قبل فتح مرحلته
        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        app(QuizService::class)->submit($beneficiary, $quiz, $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all(), 'early', $reg);
        $this->assertSame(0, $te->progress($reg)['done']); // لم يُحتسب لأن المرحلة مقفلة
        // ثم نكمل المراحل السابقة فيُحتسب الاختبار تلقائيًا عند الفتح
        foreach (['what-we-discover', 'evidence-before-judgment'] as $k) {
            \App\Models\UnitProgress::create(['user_id' => $beneficiary->id, 'unit_id' => \App\Models\ContentUnit::where('key', $k)->value('id'), 'completed_at' => now(), 'reflection' => str_repeat('تأمل ', 10)]);
        }
        \App\Models\ImportedResult::create(['user_id' => $beneficiary->id, 'source' => 'ص', 'result_text' => 'ن', 'review_status' => 'submitted_by_user']);
        \App\Models\EvidenceItem::create(['user_id' => $beneficiary->id, 'type' => 'self_info', 'title' => 'ت', 'body' => 'ب', 'stance' => 'supports']);
        $te->onEvent($beneficiary);
        $p = $te->progress($reg->refresh());
        $quizReq = collect($p['stages'][2]['requirements'])->firstWhere('type', 'quiz');
        $this->assertTrue($quizReq['done']);
        $this->assertTrue($p['stages'][2]['unlocked']);
    }

    public function test_track_with_prerequisite_cycle_cannot_publish(): void
    {
        $track = Track::where('key', 'beneficiaries')->first();
        $te = app(TrackEngine::class);
        $draft = $te->createDraft($track);
        $a = $draft->stages()->where('key', 'intro')->first();
        $b = $draft->stages()->where('key', 'tool')->first();
        \Illuminate\Support\Facades\DB::table('stage_prerequisites')->insert(['stage_id' => $a->id, 'requires_stage_id' => $b->id]);
        $this->assertNotEmpty($te->validateVersion($draft));
        $this->expectException(\DomainException::class);
        $te->publish($draft, $this->demo('admin'));
    }

    // 7 + 8: تصحيح حتمي: تعادل ونقص
    public function test_scoring_is_deterministic_with_ties_and_missing(): void
    {
        $v = Instrument::where('key', 'local-explore-demo')->first()->currentVersion->load('items');
        $sc = app(InstrumentScorer::class);
        $all = $v->items->mapWithKeys(fn ($i) => [$i->id => 'o1'])->all();
        $r1 = $sc->score($v, $all);
        $this->assertSame($r1, $sc->score($v, $all)); // حتمي
        $this->assertSame('complete', $r1['status']);
        $this->assertCount(8, array_filter([$r1['scores']['field'] + $r1['scores']['admin'] + $r1['scores']['motivate'] + $r1['scores']['analysis']]) ? range(1, 8) : []);
        // نقص: 3 من 8 فقط ← لا يكفي (نسبة دنيا 1.0)
        $partial = $v->items->take(3)->mapWithKeys(fn ($i) => [$i->id => 'o1'])->all();
        $r2 = $sc->score($v, $partial);
        $this->assertSame('insufficient', $r2['status']);
        $this->assertNull($r2['top']);
        $this->assertTrue($r2['needs_review']);
        // لا نسب ذكاء ولا احتمال نجاح في النتيجة
        $this->assertArrayNotHasKey('probability', $r1);
        $this->assertArrayNotHasKey('percentile', $r1);
        $this->assertSame([], $sc->validateAnswers($v, $all));
        $this->assertNotEmpty($sc->validateAnswers($v, [$v->items[0]->id => 'zzz']));
    }

    public function test_tie_policy_reports_tie_without_picking_a_winner(): void
    {
        $a = Attempt::where('user_id', $this->demo('team')->id)->first();
        $this->assertNull($a->result['top']);
        $this->assertSame(['admin', 'analysis'], $a->result['tie']);
    }

    // 9: المفتاح لا يصل للمتصفح، ونتيجة المحاولة القديمة ثابتة بعد تحديث الأداة
    public function test_key_not_exposed_and_old_results_unchanged_after_update(): void
    {
        $team = $this->demo('team');
        $this->actingAs($team)->get(route('instrument.show', 'local-explore-demo'))
            ->assertOk()->assertInertia(fn ($p) => $p->has('items', 8)->missing('items.0.dimension')->missing('items.0.correct')->etc());
        $this->assertStringNotContainsString('scoring_key', $this->actingAs($team)->get(route('instrument.show', 'local-explore-demo'))->getContent());
        $attempt = Attempt::where('user_id', $team->id)->first();
        $before = $attempt->result;
        $v = $attempt->version;
        $v->update(['scoring_key' => ['mode' => 'choice', 'choice' => []]]); // تحديث القواعد
        $this->assertSame($before, $attempt->fresh()->result);
        $this->assertNotEmpty($attempt->fresh()->key_snapshot['scoring_key']['choice']); // نسخة المفتاح محفوظة مع المحاولة
    }

    // 10: منع النشر غير النظامي للأدوات
    public function test_experimental_tool_cannot_be_published_as_official_or_in_production(): void
    {
        $svc = app(InstrumentService::class);
        $i = Instrument::where('key', 'local-explore-demo')->first();
        $v2 = InstrumentVersion::create(['instrument_id' => $i->id, 'version' => 2, 'status' => 'draft', 'is_synthetic' => true, 'dimensions' => [['key' => 'a', 'label' => 'a']], 'scoring_key' => ['mode' => 'choice', 'choice' => []], 'rules' => []]);
        \App\Models\InstrumentItem::create(['instrument_version_id' => $v2->id, 'position' => 1, 'text' => 'س', 'options' => [['key' => 'o1', 'label' => 'ا'], ['key' => 'o2', 'label' => 'ب']]]);
        config(['makamin.demo_mode' => false]);
        try {
            $svc->publish($v2, $this->demo('admin'));
            $this->fail('كان يجب رفض النشر');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('بيئة العرض', $e->getMessage());
        }
        // ولا يُوسم رسميًا
        $this->actingAs($this->demo('admin'))->post(route('admin.instruments.official', $i->id), ['official' => 1])->assertStatus(422);
        // مقياس مرخص بلا حقوق/اعتماد لا يُنشر
        $lic = Instrument::create(['key' => 'lic', 'name' => 'مرخص', 'kind' => 'licensed', 'is_official' => false]);
        $lv = InstrumentVersion::create(['instrument_id' => $lic->id, 'version' => 1, 'status' => 'draft', 'is_synthetic' => false, 'dimensions' => [['key' => 'a', 'label' => 'a']], 'scoring_key' => ['mode' => 'likert'], 'rules' => []]);
        \App\Models\InstrumentItem::create(['instrument_version_id' => $lv->id, 'position' => 1, 'text' => 'س', 'dimension' => 'a', 'options' => [['key' => '1', 'label' => '1'], ['key' => '2', 'label' => '2']]]);
        $this->expectException(\DomainException::class);
        $svc->publish($lv, $this->demo('admin'));
    }

    // 11: منع التكرار
    public function test_duplicate_submits_do_not_duplicate_attempts_points_quiz_or_certificates(): void
    {
        $leader = $this->demo('leader');
        $svc = app(InstrumentService::class);
        $v = Instrument::where('key', 'local-explore-demo')->first()->currentVersion->load('items');
        $a = $svc->start($leader, $v);
        $a->update(['answers' => $v->items->mapWithKeys(fn ($i) => [$i->id => 'o2'])->all()]);
        $one = $svc->submit($a, 'k1');
        $two = $svc->submit($a->refresh(), 'k1');
        $this->assertSame($one->id, $two->id);
        $this->assertSame(1, Attempt::where('user_id', $leader->id)->count());

        $quiz = Quiz::where('key', 'knowledge-basics')->first();
        $ans = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->correct_key])->all();
        $q = app(QuizService::class);
        $x = $q->submit($leader, $quiz, $ans, 'qk', null);
        $y = $q->submit($leader, $quiz, $ans, 'qk', null);
        $this->assertSame($x->id, $y->id);
        $this->assertSame(1, QuizAttempt::where('user_id', $leader->id)->count());

        $p = app(PointService::class);
        $p->award($leader, 10, 'ن', 'dup:1');
        $p->award($leader, 10, 'ن', 'dup:1');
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
