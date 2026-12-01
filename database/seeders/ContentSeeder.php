<?php

namespace Database\Seeders;

use App\Models\BankQuestion;
use App\Models\Competition;
use App\Models\CompetitionChallenge;
use App\Models\ContentUnit;
use App\Models\Instrument;
use App\Models\InstrumentAssignment;
use App\Models\InstrumentItem;
use App\Models\InstrumentVersion;
use App\Models\KnowledgeSource;
use App\Models\MethodSource;
use App\Models\Quiz;
use App\Models\Registration;
use App\Models\RoleCard;
use App\Models\Stage;
use App\Models\StageRequirement;
use App\Models\Task;
use App\Models\Track;
use App\Models\TrackVersion;
use App\Services\TrackEngine;
use App\Support\Html;
use Database\Seeders\Content\Bank;
use Database\Seeders\Content\Lessons;
use Database\Seeders\Content\Roles;
use Database\Seeders\Content\Tools;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * المحتوى التأسيسي الفعلي (قابل للتحرير من لوحة الإدارة). متكرر الأمان: يحدّث ولا يكرر ولا يحذف بيانات المستخدمين.
 * الأشخاص والمحاولات النموذجية تُبذر في DemoSeeder فقط.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->units();
        $this->bank();
        $this->quiz();
        $this->tasks();
        $this->instruments();
        $this->competition();
        $this->roles();
        $this->journeys();
        $this->assignments();
        $this->sources();
    }

    private function units(): void
    {
        foreach (Lessons::all() as [$key, $no, $title, $objective, $minutes, $body, $example, $activity, $q]) {
            ContentUnit::updateOrCreate(['key' => $key], [
                'title' => $title, 'objective' => $objective, 'minutes' => $minutes, 'lesson_no' => $no, 'position' => $no + 1, 'status' => 'published', 'is_public' => true,
                'source' => 'صياغة تعليمية أصلية لفريق مكامن استنادًا إلى مفاهيم عامة (ليست نصًا مقتبسًا من الدكتور أو الأكاديمية)', 'rights' => 'محتوى محلي مملوك للمنصة', 'kind' => 'text',
                'body' => Html::clean($body), 'example' => $example, 'activity_prompt' => $activity, 'comprehension' => $q, 'completion_method' => 'comprehension',
                'accessibility_alt' => 'المحتوى نصي كامل ومتوافق مع قارئات الشاشة؛ الجداول لها رؤوس.',
            ]);
        }
        // وحدات الإصدار الأول: تُؤرشف ولا تُحذف
        $old = ['what-we-discover', 'talent-vs-skill', 'four-areas', 'evidence-before-judgment', 'team-integration', 'role-trial', 'trust-responsibility'];
        $titles = ContentUnit::whereIn('key', $old)->pluck('title');
        ContentUnit::whereIn('key', $old)->update(['status' => 'archived', 'is_public' => false]);
        KnowledgeSource::whereIn('title', $titles)->delete();
    }

    private function bank(): void
    {
        foreach (Bank::all() as [$lesson, $topic, $text, $opts, $correct, $why]) {
            BankQuestion::updateOrCreate(['text' => $text], [
                'lesson_key' => $lesson, 'topic' => $topic, 'options' => collect($opts)->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values()->all(),
                'correct_key' => $correct, 'explanation' => $why, 'source' => 'بنك أسئلة مكامن (صياغة أصلية)', 'difficulty' => 'medium', 'status' => 'published',
            ]);
        }
    }

    private function quiz(): void
    {
        Quiz::updateOrCreate(['key' => 'knowledge-basics'], [
            'title' => 'اختبار الإتمام: أساسيات اكتشاف القوة وتفعيل الأدوار', 'description' => '10 أسئلة تُسحب بتوازن من بنك المعرفة. التصحيح على الخادم، ولا تُعرض الإجابة أثناء المحاولة المقيَّمة؛ يمكنك التدرب أولًا في وضع التدريب.',
            'mode' => 'bank', 'pick_count' => 10, 'pool_lessons' => null, 'pass_percent' => 80, 'max_attempts' => null, 'practice_enabled' => true, 'status' => 'published',
        ]);
    }

    private function tasks(): void
    {
        $defs = [
            ['small-activity', 'تنفيذ نشاط صغير ورفع الدليل', "اختر نشاطًا صغيرًا في ناديك (لقاء قصير، ترتيب مكان، تواصل مع مشاركين) وقدّمه لمشرفك للموافقة، ثم نفّذه ووثّق ما فعلت والنتيجة وما تعلمته، وارفع صورة أو ملفًا يثبت التنفيذ دون كشف بيانات الآخرين.", ['ذُكر هدف النشاط وموافقة المشرف', 'وُصف ما نُفذ فعلًا مع دليل', 'ذُكر ما تعلمه المستفيد وما سيحسنه'], 'applied'],
        ];
        foreach ($defs as [$key, $title, $desc, $criteria, $kind]) {
            Task::updateOrCreate(['key' => $key], ['title' => $title, 'description' => $desc, 'criteria' => $criteria, 'kind' => $kind]);
        }
    }

    private function instruments(): void
    {
        foreach ([Tools::interests(), Tools::clubNeeds(), Tools::performance()] as $t) {
            $inst = Instrument::updateOrCreate(['key' => $t['key']], [
                'name' => $t['name'], 'description' => $t['description'], 'kind' => 'local_exploratory', 'category' => $t['category'], 'is_official' => false,
                'audience' => $t['audience'], 'source_note' => Tools::NOT_OFFICIAL, 'rights_note' => 'محتوى محلي مملوك للمنصة وقابل للتعديل من الإدارة.',
            ]);
            $v = InstrumentVersion::where('instrument_id', $inst->id)->where('version', 1)->first()
                ?? InstrumentVersion::create(['instrument_id' => $inst->id, 'version' => 1, 'status' => 'draft']);
            $v->update(['dimensions' => $t['dimensions'], 'scoring_key' => $t['key_def'], 'rules' => $t['rules'], 'config' => $t['config'], 'is_synthetic' => false, 'status' => 'published', 'published_at' => $v->published_at ?? now()]);
            if (! DB::table('attempts')->where('instrument_version_id', $v->id)->exists() && ! DB::table('club_assessments')->where('instrument_version_id', $v->id)->exists() && ! DB::table('observation_cards')->where('instrument_version_id', $v->id)->exists()) {
                $v->items()->delete();
                foreach ($t['items'] as $i => $row) {
                    [$code, $dim, $text] = $row;
                    InstrumentItem::create(['instrument_version_id' => $v->id, 'position' => $i + 1, 'code' => $code, 'text' => $text, 'dimension' => $dim, 'reverse' => false,
                        'options' => collect($t['options'])->map(fn ($l, $k) => ['key' => (string) $k, 'label' => $l])->values()->all()]);
                }
            }
            $inst->update(['current_version_id' => $v->id]);
        }
        // أداة العرض المصطنعة القديمة: تُؤرشف (تبقى محاولاتها القديمة محفوظة)
        if ($old = Instrument::where('key', 'local-explore-demo')->first()) {
            InstrumentVersion::where('instrument_id', $old->id)->update(['status' => 'archived']);
            $old->update(['current_version_id' => null, 'category' => 'local']);
        }
    }

    private function assignments(): void
    {
        $interests = Instrument::where('key', 'makamin-interests')->first();
        foreach (Track::all() as $track) {
            InstrumentAssignment::firstOrCreate(['instrument_id' => $interests->id, 'track_id' => $track->id, 'cohort_id' => null], ['active' => true]);
        }
    }

    private function competition(): void
    {
        $c = Competition::updateOrCreate(['title' => 'تحدي القوة في العمل'], [
            'rules' => "أربع مهمات مفتوحة للجميع؛ لا تُحبس في مجال اهتمامك الأعلى. تُقيَّم كل مهمة بثلاثة معايير من 0 إلى 2 (وضوح الهدف، وجود دليل تطبيق، جودة التأمل والتعلم) فتكون درجتها من 6. هذه نقاط للتحدي فقط، ولا تحدد الموهبة أو أولوية التعيين، ولا تغير نتائج الأدوات.",
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonths(6), 'max_attempts' => 1, 'leaderboard_enabled' => true, 'tiebreak' => 'earliest', 'status' => 'open',
        ]);
        $rubric = [['key' => 'goal', 'label' => 'وضوح الهدف', 'max' => 2], ['key' => 'application', 'label' => 'وجود دليل تطبيق', 'max' => 2], ['key' => 'reflection', 'label' => 'جودة التأمل والتعلم', 'max' => 2]];
        $ch = [
            ['من الفكرة إلى التنفيذ', 'اختر فكرة نشاط صغيرًا، وحدد خطوة ونفذها بموافقة المشرف، ثم وثق ما تعلمته.'],
            ['تنظيم يصنع فرقًا', 'أنشئ جدولًا أو إجراءً يساعد الفريق، وجربه واجمع ملاحظة ممن استخدمه.'],
            ['تواصل يفتح مشاركة', 'نفذ تواصلًا مناسبًا يدعم مشاركة عضو أو يستوضح احتياجًا، دون كشف بياناته الخاصة.'],
            ['تحليل يقود لتحسين', 'حلل مشكلة بسيطة، واقترح بديلين، وجرب تحسينًا صغيرًا ووثق النتيجة.'],
        ];
        foreach ($ch as [$title, $desc]) {
            CompetitionChallenge::updateOrCreate(['competition_id' => $c->id, 'title' => $title], ['description' => $desc, 'instructions' => 'سلّم وصفًا لما فعلت، وارفع دليلًا إن أمكن، واكتب ما تعلمته.', 'points' => 6, 'requires_evidence_review' => true, 'rubric' => $rubric]);
        }
        Competition::where('title', 'تحدي الأثر الأسبوعي (توضيحي)')->update(['status' => 'closed']);
    }

    private function roles(): void
    {
        foreach (Roles::all() as $i => [$name, $purpose, $duties, $outputs, $skills, $time, $authority, $supervisor, $criteria, $items, $guidance]) {
            RoleCard::updateOrCreate(['club_id' => null, 'key' => 'role-'.($i + 1)], [
                'name' => $name, 'purpose' => $purpose, 'duties' => $duties, 'outputs' => $outputs, 'skills' => $skills, 'time_estimate' => $time, 'authority' => $authority, 'supervisor' => $supervisor,
                'success_criteria' => $criteria, 'support' => 'مرشد مسند، نموذج جاهز للمهمة، ولقاء مراجعة قصير كل أسبوع.', 'observation_items' => $items,
                'guidance' => $guidance.' (ارتباط إرشادي مستوحى من التطبيق التدريبي، وليس شرط استبعاد ولا احتكارًا للأدوار.)', 'is_seed' => true, 'position' => $i + 1,
            ]);
        }
    }

    /** رحلة «من اكتشاف القوة إلى تفعيل الدور»: 11 مرحلة لكل مسار (نسخة جديدة، السجلات القديمة تُرحَّل بعد حفظ الإنجازات المطابقة). */
    private function journeys(): void
    {
        foreach ([['leaders', 'مسار مرشحي قيادة النوادي', 'leaders', 'تأهيل مرشحي إدارة النوادي وقيادة المشاريع.'], ['team', 'مسار الفريق التنفيذي', 'team', 'تأهيل أعضاء الإدارة والمسؤولين عن البرامج والتشغيل.'], ['beneficiaries', 'مسار المستفيدين', 'beneficiaries', 'اكتشاف الاستعدادات وفرص الممارسة والخدمة.']] as [$k, $n, $a, $d]) {
            Track::firstOrCreate(['key' => $k], ['name' => $n, 'audience' => $a, 'description' => $d]);
        }
        $tasks = ['beneficiaries' => ['small-activity'], 'team' => ['small-activity', 'role-trial-plan'], 'leaders' => ['small-activity', 'club-activity-analysis', 'case-leaders-1', 'case-leaders-2']];
        foreach (Track::with('currentVersion')->get() as $track) {
            if (($track->currentVersion?->config['journey'] ?? null) === 'discovery-to-role') {
                continue;
            }
            $b = $track->key === 'beneficiaries';
            $L = fn ($k, $t) => ['lesson', $k, $t];
            $stages = [
                ['welcome', 'أهلًا بك في مكامن', 1, [$L('welcome', 'وحدة: أهلًا بك في مكامن (الغرض وحماية بياناتك)')], []],
                ['interests', 'تأمل اهتماماتك', 3, [['instrument', 'makamin-interests', 'مؤشر مكامن للاهتمامات بأنواع العمل (مع سؤالي التأمل)', true, ['requires_reflection' => true]]], ['welcome']],
                ['strength-skill', 'افهم القوة والمهارة', 5, [$L('why-strengths', 'وحدة: لماذا نكتشف نقاط القوة؟'), $L('aptitude-skill-performance', 'وحدة: الفرق بين الاستعداد والمهارة والأداء')], ['interests']],
                ['work-fields', 'تعرف إلى مجالات العمل', 8, [$L('field-interest', 'وحدة: الاهتمام بالعمل الميداني'), $L('organizing-interest', 'وحدة: الاهتمام بالعمل التنظيمي'), $L('people-interest', 'وحدة: الاهتمام بالتواصل ودعم الأشخاص'), $L('analysis-interest', 'وحدة: الاهتمام بالتحليل والتخطيط'), $L('integrated-team', 'وحدة: فريق متكامل')], ['strength-skill']],
                ['evidence', 'اجمع شواهدك', 11, [$L('evidence', 'وحدة: كيف نجمع شاهدًا؟'), ['observation', null, 'سجّل موقفين (شاهدين) من واقعك', true, ['min_count' => 2]]], ['work-fields']],
                ['quiz', 'اختبر فهمك', 14, [['quiz', 'knowledge-basics', 'اختبار المعرفة (80% للنجاح)']], ['evidence']],
                ['task', 'جرّب مهمة', 18, array_merge([$L('small-trial', 'وحدة: تجربة صغيرة وتغذية راجعة')], array_map(fn ($k) => ['task', $k, 'مهمة: '.Task::where('key', $k)->value('title')], $tasks[$track->key])), ['quiz']],
                ['review-exp', 'راجع تجربتك', 22, [$L('responsibility', 'وحدة: المسؤولية والأمانة في العمل'), ['observation_card', null, 'بطاقة ملاحظة أدائك من المشرف', ! $b]], ['task']],
                ['plan', 'اختر خطوة تنمية', 26, [$L('plan-30', 'وحدة: خطة تنمية لمدة 30 يومًا'), ['plan', null, 'خطة تنمية 30 يومًا (هدف وممارسة وموعد ومؤشر)']], ['review-exp']],
                ['report', 'تقرير الإتمام', 28, [['review', null, 'مراجعة المرشد لملفك واعتماد التقرير']], ['plan']],
                ['activate', 'تفعيل الدور', 35, [$L('role-analysis', 'وحدة: تحليل الدور قبل اختيار صاحبه'), ['role_trial', null, $b ? 'تجربة دور (عند ملاءمة مسارك)' : 'تجربة دور بقرار بشري وموافقتك', ! $b]], ['report']],
            ];
            DB::transaction(function () use ($track, $stages) {
                $next = (TrackVersion::where('track_id', $track->id)->max('version') ?? 0) + 1;
                TrackVersion::where('track_id', $track->id)->where('status', 'published')->update(['status' => 'archived']);
                $v = TrackVersion::create(['track_id' => $track->id, 'version' => $next, 'status' => 'published', 'published_at' => now(),
                    'config' => ['journey' => 'discovery-to-role', 'name' => 'رحلتي من اكتشاف القوة إلى تفعيل الدور', 'note' => 'مدد تشغيلية أولية قابلة للتعديل وليست قواعد علمية منسوبة للدكتور']]);
                $map = [];
                foreach ($stages as $i => [$key, $name, $due, $reqs, $pre]) {
                    $st = Stage::create(['track_version_id' => $v->id, 'position' => $i + 1, 'key' => $key, 'name' => $name, 'due_days' => $due]);
                    $map[$key] = $st->id;
                    foreach ($reqs as $j => $r) {
                        StageRequirement::create(['stage_id' => $st->id, 'type' => $r[0], 'ref_key' => $r[1], 'title' => $r[2], 'required' => $r[3] ?? true, 'params' => $r[4] ?? null, 'position' => $j + 1]);
                    }
                    foreach ($pre as $p) {
                        DB::table('stage_prerequisites')->insert(['stage_id' => $st->id, 'requires_stage_id' => $map[$p]]);
                    }
                }
                $track->update(['current_version_id' => $v->id]);
                app(TrackEngine::class)->migrate($v, null); // ترحيل التسجيلات القائمة مع حفظ الإنجازات المطابقة
            });
            foreach (Registration::whereIn('status', ['accepted', 'in_progress', 'needs_completion', 'awaiting_mentor', 'role_trial'])->get() as $reg) {
                app(TrackEngine::class)->sync($reg);
            }
        }
    }

    /** سجل المصادر: ما قُرئ فعلًا وما لم يُتح. لا ادعاء بقراءة ما يتطلب تسجيل دخول. */
    private function sources(): void
    {
        $day = now()->toDateString();
        $rows = [
            ['برنامج الممارس المعتمد في اكتشاف نقاط القوة الفطرية (ip3.lovable.app)', '4Talents Academy', 'https://ip3.lovable.app/', 'reference', 'read', 'قُرئت الصفحة العامة (صفحة تسويقية): برنامج تدريبي للممارسين، دفعة بتاريخ معلن، 10 ورشات، 4 ذكاءات فطرية، أداة تحليل تستند إلى «لحن القول» و«السيماء»، تدريب 1:1، وأكواد تقارير. لا تتضمن أسئلة مقياس ولا مفتاحًا. ما استُفيد منه: فصل برنامج تأهيل الممارس واعتماده عن شهادة الإتمام داخل مكامن؛ لا اعتماد ممارس يمنحه مكامن.'],
            ['مقياس بوصلة الموهبة 4Ti — مكتبة 4Talents', '4Talents Academy', 'https://library.4talents.academy/assessment', 'reference', 'login_required', 'قُرئت الصفحة العامة فقط: نتيجة أولية مجانية ومحاولة واحدة لكل حساب، مراجعة الإجابات قبل التأكيد ثم تثبيت النتيجة، وحزمة موسعة اختيارية (خريطة الذكاء والمواهب، هرم القدرات، نماذج، دليل خطة تطبيقية من 4 خطوات). بدء المقياس يتطلب تسجيل الدخول، فلم يُطّلع على عباراته ولا مفتاحه ولا قواعد تفسيره، ولا يُدّعى استخراجها. ما استُفيد منه: تصميم تجربة المراجعة قبل التأكيد وتثبيت المحاولة وفصل الأداة الأصلية عن أدوات مكامن المحلية.'],
            ['فهرس البرامج التدريبية (learn.4talents.academy)', '4Talents Academy', 'https://learn.4talents.academy/all-sections/courses', 'reference', 'partial', 'قُرئت صفحة الفهرس العامة: عناوين دورات ومدد ومحاضرين وأسعار؛ منها «دورك الريادي المؤثر» و«اكتشف دورك العلمي والشرعي الأنسب» و«المنهجية النبوية في إدارة المواهب». لم تُقرأ محتويات الدورات المدفوعة/المحمية. ما استُفيد منه: إطار مفاهيم الأدوار وفصل الاكتشاف عن التطبيق وخطة التمكين، مع صياغة أصلية داخل دروس مكامن.'],
        ];
        foreach ($rows as [$title, $owner, $url, $kind, $status, $notes]) {
            MethodSource::updateOrCreate(['title' => $title], ['owner' => $owner, 'url' => $url, 'kind' => $kind, 'approval_status' => 'approved', 'notes' => $notes, 'accessed_on' => $day, 'access_status' => $status]);
        }
        MethodSource::updateOrCreate(['title' => 'الدروس التأسيسية (13) وبنك الأسئلة (30) وأدوات مكامن الثلاث'], ['owner' => 'فريق مكامن', 'url' => null, 'kind' => 'local_content', 'approval_status' => 'pending', 'access_status' => 'read', 'accessed_on' => $day,
            'notes' => 'صياغات أصلية مستخلصة من المفاهيم المرجعية العامة؛ ليست نصوصًا مقتبسة ولا معتمدة رسميًا من الدكتور أو الأكاديمية. تحتاج مراجعة مسؤول المنهجية. الأدوات الثلاث مستقلة عن مقياس 4Ti وغير معيارية.']);
    }
}
