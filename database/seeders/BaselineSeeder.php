<?php

namespace Database\Seeders;

use App\Models\Association;
use App\Models\AutomationRule;
use App\Models\Badge;
use App\Models\CertificateTemplate;
use App\Models\ContentUnit;
use App\Models\Form;
use App\Models\FormVersion;
use App\Models\Instrument;
use App\Models\KnowledgeSource;
use App\Models\MethodSource;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\RoleCard;
use App\Models\SitePage;
use App\Models\Stage;
use App\Models\StageRequirement;
use App\Models\Task;
use App\Models\Track;
use App\Models\TrackVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** المحتوى الأولي المشترك بين العرض والإنتاج (بلا مستخدمين ولا نتائج مختلقة). */
class BaselineSeeder extends Seeder
{
    public function run(): void
    {
        Association::firstOrCreate(['slug' => 'positive-development'], ['name' => 'جمعية التنمية الإيجابية', 'name_en' => 'Positive Development Association', 'settings' => ['logo' => null, 'note' => 'يُضاف الشعار الرسمي من الإدارة']]);
        $this->tasks();
        $this->form();
        $this->call(ContentSeeder::class);
        $this->certificates();
        $this->badges();
        $this->knowledge();
        $this->sources();
        $this->pages();
        $this->rules();
    }



    private function tasks(): void
    {
        $defs = [
            ['evidence-statement', 'من «أنا قائد» إلى شاهد', 'اختر صفة تصف بها نفسك (مثل: منظم، مبادر، مقنع) وحوّلها إلى موقف حقيقي ومخرج ودليل يمكن التحقق منه.', ['ذُكر موقف حقيقي بتاريخ وسياق', 'ذُكر المخرج الفعلي', 'ذُكر دليل أو شاهد يمكن التحقق منه']],
            ['club-activity-analysis', 'تحليل نشاط نادٍ', 'اختر نشاطًا من أنشطة ناديك، وحلل المهام اللازمة له، ثم حدد الأدوار المطلوبة ومن يملك الدليل على كل جزء.', ['حُددت المهام بوضوح', 'رُبط كل دور بمهارات مطلوبة', 'ذُكرت أدوار غير مغطاة إن وجدت']],
            ['role-trial-plan', 'خطة تجربة دور', 'اتفق مع مشرفك على مهمة قصيرة لتجربة دور، وحدد المخرج المتوقع ومعيار النجاح والدعم المطلوب.', ['مهمة قصيرة محددة', 'معيار نجاح قابل للقياس', 'مشرف ودعم محددان']],
            ['case-leaders-1', 'حالة عملية للقادة (1): نادٍ يمر بتوتر علاقات', 'نادٍ مستقر تشغيليًا لكن العلاقات بين أعضاء الفريق متوترة. اقترح كيف توزع المسؤوليات وكيف تتأكد من الأدلة قبل أي تكليف.', ['حُللت حالة النادي', 'اقتُرح توزيع مسؤوليات على فريق لا على شخص واحد', 'ذُكر كيف تجمع الأدلة']],
            ['case-leaders-2', 'حالة عملية للقادة (2): تأسيس واستقطاب', 'نادٍ جديد يحتاج استقطابًا وتأسيسًا. حدد الأدوار الأولى ومعايير تجربة كل دور.', ['حُددت أدوار التأسيس', 'وُضعت معايير تجربة', 'ذُكرت خطة متابعة 30 يومًا']],
        ];
        foreach ($defs as [$key, $title, $desc, $criteria]) {
            Task::updateOrCreate(['key' => $key], ['title' => $title, 'description' => $desc, 'criteria' => $criteria, 'kind' => str_starts_with($key, 'case') ? 'case_study' : 'applied']);
        }
    }



    private function form(): void
    {
        $form = Form::firstOrCreate(['club_id' => null, 'key' => 'registration-default'], ['name' => 'نموذج التسجيل الأولي']);
        if (FormVersion::where('form_id', $form->id)->exists()) {
            return;
        }
        $opt = fn (array $m) => array_map(fn ($v, $l) => ['value' => $v, 'label' => $l], array_keys($m), $m);
        $schema = ['sections' => [
            ['key' => 'basic', 'title' => 'البيانات الأساسية', 'fields' => [
                ['key' => 'full_name', 'type' => 'text', 'label' => 'الاسم', 'required' => true],
                ['key' => 'certificate_name', 'type' => 'text', 'label' => 'الاسم المطلوب على الشهادة', 'required' => true, 'help' => 'يظهر كما تكتبه على شهادتك.'],
                ['key' => 'phone', 'type' => 'phone', 'label' => 'رقم الجوال', 'required' => false],
                ['key' => 'age_group', 'type' => 'select', 'label' => 'الفئة العمرية', 'required' => true, 'options' => $opt(['adult' => 'بالغ', 'youth' => 'شاب/شابة (فوق 15 ودون 18)', 'minor' => 'دون 15 سنة'])],
                ['key' => 'guardian_note', 'type' => 'textarea', 'label' => 'بيانات ولي الأمر للتوثيق (للقاصرين)', 'required' => true, 'show_if' => ['field' => 'age_group', 'equals' => 'minor']],
            ]],
            ['key' => 'profile', 'title' => 'ملفك الأولي (مختصر ويُستكمل تدريجيًا)', 'fields' => [
                ['key' => 'interests', 'type' => 'checkbox_multi', 'label' => 'الاهتمامات', 'required' => false, 'options' => $opt(['field' => 'العمل الميداني', 'admin' => 'التنظيم والإدارة', 'people' => 'العلاقات والتحفيز', 'analysis' => 'التحليل والتخطيط', 'media' => 'الإعلام', 'service' => 'الخدمة والتطوع'])],
                ['key' => 'experience', 'type' => 'textarea', 'label' => 'الخبرات', 'required' => false, 'show_if' => ['context' => 'track', 'in' => ['leaders', 'team']]],
                ['key' => 'availability', 'type' => 'select', 'label' => 'التفرغ', 'required' => true, 'options' => $opt(['low' => 'أقل من ساعتين أسبوعيًا', 'mid' => 'من 2 إلى 5 ساعات', 'high' => 'أكثر من 5 ساعات'])],
                ['key' => 'goal', 'type' => 'textarea', 'label' => 'الهدف من المشاركة', 'required' => true, 'min' => 15],
                ['key' => 'accessibility_need', 'type' => 'textarea', 'label' => 'احتياج تيسير (اختياري)', 'required' => false],
            ]],
            ['key' => 'consents', 'title' => 'الموافقات', 'fields' => [
                ['key' => 'consent_participation', 'type' => 'consent', 'consent_type' => 'participation', 'label' => 'أوافق على المشاركة في رحلة مكامن وفق الخصوصية والشروط.', 'required' => true],
                ['key' => 'consent_data', 'type' => 'consent', 'consent_type' => 'data_use', 'label' => 'أوافق على استخدام بياناتي (دون تحديد هويتي) لتحسين المنصة. (اختياري)', 'required' => false],
            ]],
        ]];
        $v = FormVersion::create(['form_id' => $form->id, 'version' => 1, 'status' => 'published', 'schema' => $schema, 'published_at' => now()]);
        $form->update(['current_version_id' => $v->id]);
    }


    private function certificates(): void
    {
        $defs = [
            ['discovery', 'discovery', 'شهادة إتمام رحلة الاكتشاف', 'أتمّ رحلة الاكتشاف في منصة مكامن، وأنجز متطلباتها المقررة.', ['registration_completed' => true]],
            ['knowledge', 'program', 'شهادة إتمام اختبار المعرفة', 'اجتاز اختبار المعرفة «أساسيات اكتشاف القوة وتفعيل الأدوار» بالدرجة المقررة.', ['quiz_passed' => ['knowledge-basics']]],
            ['role-trial', 'role_trial', 'شهادة إتمام تجربة دور', 'أتمّ تجربة دور بمعيار نجاح معلن ومتابعة مسجلة.', ['role_trial_completed' => true]],
        ];
        foreach ($defs as [$key, $kind, $title, $body, $cond]) {
            CertificateTemplate::updateOrCreate(['key' => $key], ['kind' => $kind, 'title' => $title, 'body_text' => $body, 'issuer_name' => 'جمعية التنمية الإيجابية — منصة مكامن', 'active' => true, 'conditions' => $cond,
                'signatories' => [['name' => 'محمد سعد الغامدي', 'title' => 'مدير المنصة']]]);
        }
    }

    private function badges(): void
    {
        foreach ([
            ['applied-first', 'أول تطبيق موثق', 'application', 'قُبلت له مهمة تطبيقية بعد مراجعة.'], ['team-player', 'روح الفريق', 'collaboration', 'ساهم في مهمة جماعية موثقة.'],
            ['service-hours', 'خدمة موثقة', 'service', 'أنجز خدمة أو تطوعًا موثقًا في النادي.'], ['steady', 'استمرار', 'persistence', 'أكمل متابعة 30 يومًا دون انقطاع.'],
            ['improver', 'تحسن موثق', 'documented_improvement', 'أظهرت المراجعات تحسنًا موثقًا في مهارة محددة.'],
        ] as [$k, $n, $c, $cr]) {
            Badge::updateOrCreate(['key' => $k], ['name' => $n, 'category' => $c, 'criteria' => $cr]);
        }
    }

    private function knowledge(): void
    {
        foreach (ContentUnit::where('status', 'published')->get() as $u) {
            KnowledgeSource::updateOrCreate(['title' => $u->title], [
                'source_label' => 'وحدة تعلم محلية (إعداد فريق المنصة)', 'page' => null, 'version' => (string) $u->version, 'approval_status' => 'approved', 'allowed_for_ai' => true, 'body' => strip_tags($u->body),
            ]);
        }
    }

    private function sources(): void
    {
        $rows = [
            ['دليل توظيف الذكاء الأربعة (12 صفحة) — رحلة سفراء الإيجابية إلى تركيا 2026', null, 'reference', 'approved', 'مادة أولى: ثلاثة اتجاهات، خريطة 18 دورًا، بطاقة شخصية، خريطة فريق، خطة 30 يومًا. الأسئلة التطبيقية فيها اجتهادية وليست المقياس الرسمي، وبعضها بُني على ملخصات تفريغ آلي.'],
            ['دورة «دورك المؤثر» (ملخص 18 صفحة)', null, 'reference', 'approved', 'مادة ثانية: اكتشاف الاستعدادات، الموهبة والقدرة، بوصلة القيادة، فهم الحديث والسلوك، تعدد الأدلة، خطة التمكين. لا تتضمن تفريغًا كاملًا، ونسب بعض التصنيفات التاريخية غير محسومة فلا تُنشر حقائق قطعية.'],
            ['وحدات التعلم الثماني (صياغة محلية)', null, 'local_content', 'pending', 'صياغات تعليمية محلية مستلهمة من الخلاصة، وليست نصوصًا مقتبسة ولا معتمدة رسميًا من الأكاديمية. تحتاج مراجعة مسؤول المنهجية.'],
            ['فجوة: بنك الأسئلة الأصلي للمقياس', null, 'gap', 'pending', 'لم يتوفر. لا يُفترض أن عدد الأسئلة 18؛ الإشارة إليه في ملخص سابق لا تحدد النسخة الرسمية الحالية.'],
            ['فجوة: مفتاح التصحيح والأوزان وقواعد التفسير الكاملة', null, 'gap', 'pending', 'لم يتوفر. المحرك جاهز لاستقبالها بعد استكمال المادة وإذن الاستخدام ومراجعتها.'],
            ['فجوة: توثيق تكامل API أو SSO مع الأكاديمية', null, 'gap', 'pending', 'لم يتوفر. يوجد Adapter مستقبلي دون اختلاق واجهات.'],
            ['فجوة: اتفاق موثق مع الدكتور أو الأكاديمية', null, 'gap', 'pending', 'لا تُعرض شراكة أو إشراف أو اعتماد رسمي حتى يضاف اتفاق موثق يجيز ذلك.'],
            ['فجوة: مرجع لصلاحية الأدوات للأطفال', null, 'gap', 'pending', 'لا تُفترض صلاحية أداة الكبار للأطفال دون مرجع مناسب.'],
        ];
        foreach ($rows as [$t, $u, $k, $s, $n]) {
            MethodSource::updateOrCreate(['title' => $t], ['url' => $u, 'owner' => null, 'kind' => $k, 'approval_status' => $s, 'notes' => $n]);
        }
    }

    private function pages(): void
    {
        foreach (config('site_content.pages') as $slug => $p) {
            SitePage::updateOrCreate(['slug' => $slug], ['title' => $p['title'], 'blocks' => $p['blocks'], 'published' => true, 'position' => 0]);
        }
    }

    private function rules(): void
    {
        $rules = [
            ['قبول التسجيل يلحق بالمسار ويرسل تهيئة', 'registration.accepted', [], 'notify', ['title' => 'أهلًا بك في مكامن', 'body' => 'قُبل التحاقك. افتح «رحلتي» لتعرف خطوتك التالية.'], 0],
            ['استيفاء الشروط يصدر شهادة الاكتشاف', 'journey.completed', [], 'issue_certificate', ['template_key' => 'discovery'], 0],
            ['بدء التجربة يفتح متابعات 30 و60 و90', 'role_trial.started', [], 'open_followup', [], 0],
            ['تسليم المهمة يرسل إشعار استلام', 'task.submitted', [], 'notify', ['title' => 'استلمنا مهمتك', 'body' => 'ستصلك ملاحظات المقيم قريبًا.'], 0],
            ['التأخر يرسل تذكيرًا', 'task.overdue', [], 'notify', ['title' => 'تذكير بمرحلة متأخرة', 'body' => 'تجاوزت مرحلة موعدها المقترح. افتح «رحلتي» لمواصلة التقدم.'], 0],
            ['استحقاق متابعة الدور يرسل تذكيرًا', 'followup.due', [], 'notify', ['title' => 'حان موعد متابعة الدور', 'body' => 'افتح «تجاربي» لمراجعة متابعتك.', 'url' => '/trials'], 0],
        ];
        foreach ($rules as [$n, $e, $c, $a, $p, $d]) {
            AutomationRule::updateOrCreate(['name' => $n], ['event' => $e, 'conditions' => $c ?: null, 'action' => $a, 'params' => $p ?: null, 'delay_minutes' => $d, 'max_per_subject' => 1, 'enabled' => true]);
        }
    }
}
