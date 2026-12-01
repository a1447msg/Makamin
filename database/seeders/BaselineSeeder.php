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
        $this->units();
        $this->quiz();
        $this->tasks();
        $this->roleCards();
        $this->instruments();
        $this->form();
        $this->tracks();
        $this->certificates();
        $this->badges();
        $this->knowledge();
        $this->sources();
        $this->pages();
        $this->rules();
    }

    private function units(): void
    {
        $rows = [
            ['what-we-discover', 'الوحدة الأولى: ما الذي نكتشفه؟', 'نفهم الاستعدادات والميول، ثم نبحث عن شواهدها وفرص تنميتها.', 'اكتب موقفين شعرت فيهما بجودة أدائك.',
                "<p>الاستعداد ميلٌ يظهر في سلوكك الطبيعي المتكرر: ما تبادر إليه، وما تختاره من أنشطة، والبيئة التي تحسن فيها الأداء.</p><p>نبدأ بالانتباه لا بالحكم: نلاحظ، ثم نبحث عن شواهد، ثم نبحث عن فرص لتنمية ما نلاحظه.</p>"],
            ['talent-vs-skill', 'الوحدة الثانية: الموهبة والمهارة', 'الاستعداد لا يغني عن التعلم والممارسة.', 'اختر مهارة لازمة لتفعيل قوة تلاحظها في نفسك.',
                "<p>الموهبة استعداد، والمهارة تنمو بالتعلم والممارسة، والقدرة الفعلية تتبين في الأداء.</p><p>قد تملك استعدادًا للتواصل، لكنك تحتاج مهارة إدارة الاجتماعات لتؤدي دورًا بجودة.</p>"],
            ['four-areas', 'الوحدة الثالثة: مجالات القوة الأربعة', 'التعرف إلى الأوصاف الأربعة بوصفها أدوات فهم وتكامل.', 'صف كيف يحتاج مشروع واحد إلى التفكير والتنظيم والتنفيذ والتواصل.',
                "<p>أوصاف الميول الأربعة: ميداني (تكتيكي)، إداري (لوجستي)، تحفيزي (دبلوماسي)، تحليلي (استراتيجي).</p><p>هي أدوات للفهم والتكامل، ولا يحتكر نمطٌ مهارة أو دورًا، ولا يُعد نمطٌ أرقى من غيره.</p>"],
            ['evidence-before-judgment', 'الوحدة الرابعة: الشاهد قبل الحكم', 'الملاحظة الواقعية أقوى من إطلاق الألقاب.', 'حوّل عبارة «أنا قائد» إلى موقف ومخرج ودليل.',
                "<p>عبارة مثل «أنا قائد» لقب. أما «قدت فريق ستة أشخاص في ترتيب فعالية وسلّمنا البرنامج قبل موعده بيوم» فشاهد.</p><p>لا يكفي موقف عارض للحكم، ولا تكفي الخبرة الوظيفية لإثبات الاستعداد.</p>"],
            ['team-integration', 'الوحدة الخامسة: تكامل الفريق', 'نجاح المهمة يحتاج توزيعًا واضحًا للمسؤوليات.', 'حلل نشاط نادٍ وحدد الأدوار اللازمة له.',
                "<p>المشروع يحتاج فريقًا متكاملًا. حلل المهمة أولًا ثم اسأل: من يملك الدليل على قدرته على كل جزء؟</p><p>الحماسة والرغبة لا تكفيان وحدهما لاختيار صاحب الدور.</p>"],
            ['role-trial', 'الوحدة السادسة: تجربة الدور', 'نختبر الملاءمة بمهمة محددة ومعيار نجاح.', 'اتفق على مهمة قصيرة ومخرج متوقع.',
                "<p>التجربة مهمة قصيرة بمعيار نجاح معلن ومشرف ودعم واضح، تنتهي بمراجعة: نثبّت الدور أو نعدّله أو نجرب بديلًا.</p>"],
            ['trust-responsibility', 'الوحدة السابعة: الأمانة والمسؤولية', 'قبول الدور يرتبط بقدرة والتزام ووضوح.', 'اكتب التزامات العمل المطلوبة في الدور.',
                "<p>إسناد المسؤوليات أمانة. لا تقبل دورًا لا تستطيع الوفاء بوقته ومتطلباته، ولا تُسنده لمن لا يملك الدليل.</p>"],
            ['plan-30', 'الوحدة الثامنة: خطة الثلاثين يومًا', 'نربط التعلم بممارسة وموعد ومؤشر تقدم.', 'أعدّ خطة قابلة للمراجعة.',
                "<p>خطة جيدة: هدف واحد محدد، دور مستهدف، مهارات ذات أولوية، قراءات وعلاقات وخبراء بقدر الحاجة، ممارسة فعلية، موعد، مؤشر إنجاز، ومراجعة مرشد.</p>"],
        ];
        foreach ($rows as $i => [$key, $title, $obj, $activity, $body]) {
            ContentUnit::updateOrCreate(['key' => $key], [
                'title' => $title, 'objective' => $obj, 'minutes' => 15, 'source' => 'صياغة تعليمية محلية مستلهمة من الخلاصة المنهجية (ليست نصًا مقتبسًا ولا مادة معتمدة رسميًا من الأكاديمية)',
                'rights' => 'محتوى محلي من إعداد فريق المنصة', 'version' => 1, 'status' => 'published', 'kind' => 'text', 'body' => $body,
                'accessibility_alt' => 'المحتوى نصي كامل ومتوافق مع قارئات الشاشة.', 'activity_prompt' => $activity, 'completion_method' => 'reflection', 'position' => $i + 1,
            ]);
        }
    }

    private function quiz(): void
    {
        $q = Quiz::updateOrCreate(['key' => 'knowledge-basics'], ['title' => 'اختبار معرفة: أساسيات اكتشاف القوة وتفعيل الأدوار', 'pass_percent' => 80, 'max_attempts' => null, 'status' => 'draft']);
        $qs = [
            ['ما الفرق بين الاستعداد والمهارة؟', [['a', 'لا فرق بينهما'], ['b', 'الاستعداد ميل أولي والمهارة تنمو بالتعلم والممارسة'], ['c', 'المهارة فطرية والاستعداد مكتسب'], ['d', 'الاستعداد يثبت بالاستبانة وحدها']], 'b', 'الاستعداد ميل يظهر في السلوك الطبيعي، أما المهارة فتنمو بالتعلم والممارسة وتتبين في الأداء.', 'الوحدة الثانية'],
            ['لماذا نجمع أكثر من شاهد قبل الحكم على الشخص؟', [['a', 'لأن الاستبانة الواحدة تكفي'], ['b', 'لأن الموقف العارض والأداة الواحدة قد يضللان، وتعدد الأدلة يقلل الخطأ'], ['c', 'لإطالة الرحلة فقط'], ['d', 'لأن الشواهد تغني عن المقياس']], 'b', 'لا يُختزل الشخص في استبانة واحدة ولا موقف واحد؛ تُجمع ملاحظات وأنشطة وأداء وتأثير.', 'الوحدة الرابعة'],
            ['من يستطيع ممارسة القيادة؟', [['a', 'نمط واحد فقط'], ['b', 'أصحاب النمط الاستراتيجي فقط'], ['c', 'أي نمط، فقد تتجلى القيادة في الميدان أو التنظيم أو الإلهام أو التخطيط'], ['d', 'من يتكلم أكثر']], 'c', 'لا يوجد نمط يحتكر القيادة، وكثرة الكلام لا تحدد النمط.', 'الوحدة الثالثة'],
            ['ما أول خطوة قبل اختيار شخص لدور؟', [['a', 'اختيار الأكثر حماسة'], ['b', 'تحليل المهمة ومتطلباتها ثم البحث عن الأدلة'], ['c', 'الاختيار بالقرعة'], ['d', 'تكليف من نعرفه']], 'b', 'نحلل المهمة أولًا ثم ننظر في الأدلة؛ الحماسة وحدها لا تكفي.', 'الوحدة الخامسة'],
            ['ما الفرق بين المقياس والمسابقة؟', [['a', 'لا فرق'], ['b', 'المقياس لاستكشاف الميول بحسب أداته، والمسابقة للتحفيز بنقاط معلنة ولا تغير نتيجة المقياس'], ['c', 'المسابقة أدق من المقياس'], ['d', 'نقاط المسابقة تعدل نتيجة المقياس']], 'b', 'أدوات المنصة منفصلة: المقياس، اختبار المعرفة، المهمة التطبيقية، المسابقة، نسبة الإكمال، وملف الجاهزية.', 'الوحدة الثالثة'],
            ['هل شهادة إتمام الرحلة تعني التعيين مديرًا؟', [['a', 'نعم دائمًا'], ['b', 'نعم إذا نجح في الاختبار'], ['c', 'لا، الشهادة تثبت الإنجاز فقط والتكليف قرار بشري'], ['d', 'نعم بعد 30 يومًا']], 'c', 'إتمام الرحلة لا يساوي التعيين، والقرار النهائي بشري بعد تجربة وموافقة.', 'الوحدة السادسة'],
            ['لماذا نحتاج التعلم والتجربة بعد اكتشاف القوة؟', [['a', 'لا حاجة لهما'], ['b', 'لأن معرفة القوة تلزمها فرصة تطبيق ومهارة وممارسة'], ['c', 'لأن القوة تزول بدون تجربة'], ['d', 'للحصول على نقاط']], 'b', 'معرفة القوة ينبغي أن تتبعها فرصة تطبيق، والقدرة تتبين في الأداء.', 'الوحدة الثانية'],
            ['ماذا نفعل عندما تتعارض الأدلة؟', [['a', 'نتجاهل المخالف'], ['b', 'نحذف الشاهد القديم'], ['c', 'نراجع التوزيع ونجمع أدلة إضافية ونسجل المخالف للمراجع'], ['d', 'نطبق قرار أول مرشد']], 'c', 'يُعاد النظر في التوزيع عند ظهور أدلة جديدة، ويظهر تعارض الشواهد للمراجع.', 'الوحدة الرابعة'],
        ];
        $q->questions()->delete();
        foreach ($qs as $i => [$t, $opts, $c, $e, $s]) {
            QuizQuestion::create(['quiz_id' => $q->id, 'position' => $i + 1, 'text' => $t, 'options' => array_map(fn ($o) => ['key' => $o[0], 'label' => $o[1]], $opts), 'correct_key' => $c, 'explanation' => $e, 'source' => $s, 'points' => 1]);
        }
        $q->update(['status' => 'published']);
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

    private function roleCards(): void
    {
        $cards = [
            ['التخطيط ونموذج العمل ومؤشرات الأثر', 'ارتباط إرشادي بالاستراتيجي.'],
            ['بناء المنهج والبرنامج التربوي', 'استراتيجي مع مساهمة دبلوماسية.'],
            ['متابعة التنفيذ والجدول الأسبوعي', 'ارتباط إرشادي باللوجستي.'],
            ['المالية والاشتراكات والعهد', 'تنظيم ودقة مع تأهيل ومراجعة مالية مناسبة.'],
            ['التسجيل والبيانات والمنصة', 'تنظيم وتشغيل؛ والبرمجة مهارة مستقلة تقيم بأدلتها.'],
            ['المقر والتجهيزات والمستودع', 'مسؤولية ومتابعة وتنظيم.'],
            ['الرعاية والعمل التطوعي الإنساني', 'استعداد للرعاية والمسؤولية، دون حصرها في نمط.'],
            ['الرحلات والمخيمات والزيارات', 'مبادرة وتنفيذ ميداني مع تنظيم مكمل.'],
            ['الرياضة والدوري والمسابقات', 'تفاعل ميداني وإدارة نشاط.'],
            ['السلامة والطوارئ', 'كفاءة وتدريب سلامة مثبتان مع قدرة على التعامل الميداني.'],
            ['تنمية الموارد والتفاوض', 'فتح فرص وتفاوض مع متابعة منظمة.'],
            ['الشراكات وتفعيلها', 'تفاوض ثم متابعة؛ ويمكن تقسيمهما على شخصين.'],
            ['الإعلام الرقمي وقصص الأثر', 'تواصل وصياغة وإنتاج، مع تقييم مهارات الإعلام مستقلًا.'],
            ['المربي والموجه للمجموعة', 'تواصل وبناء ثقة مع تأهيل تربوي.'],
            ['الكلمات واللقاءات القيمية', 'إلهام وتواصل مع أهلية علمية للمادة.'],
            ['استقبال الجدد والتواصل مع الأهالي', 'احتواء وتواصل مع متابعة منظمة.'],
            ['اكتشاف المواهب وتحديد الأدوار', 'فهم وملاحظة وتحليل مع تأهيل الممارس.'],
            ['قيادة النادي', 'بحسب المرحلة والمهمة والكفاءة والخبرة والأمانة والتفرغ.'],
        ];
        foreach ($cards as $i => [$name, $guide]) {
            RoleCard::updateOrCreate(['club_id' => null, 'key' => 'role-'.($i + 1)], [
                'name' => $name, 'position' => $i + 1, 'is_seed' => true,
                'purpose' => 'يُستكمل الغرض من إدارة النادي قبل ترشيح أي شخص لهذا الدور.',
                'duties' => ['تُحدد المهام من إدارة النادي'], 'outputs' => ['تُحدد المخرجات المتوقعة'], 'skills' => ['تُحدد المهارات المطلوبة'],
                'time_estimate' => 'يُحدد', 'authority' => 'تُحدد الصلاحيات', 'supervisor' => 'يُحدد المشرف', 'success_criteria' => 'يُحدد معيار نجاح قابل للقياس', 'support' => 'يُحدد الدعم اللازم',
                'guidance' => $guide.' (ارتباط إرشادي مستوحى من التطبيق التدريبي، وليس شرط استبعاد جامدًا ولا احتكارًا للأدوار.)',
            ]);
        }
    }

    private function instruments(): void
    {
        Instrument::updateOrCreate(['key' => 'talent-compass-4ti'], [
            'name' => 'بوصلة الموهبة 4Ti (أكاديمية 4Talents)', 'kind' => 'external', 'is_official' => false, 'audience' => 'يُحدد من المصدر',
            'source_note' => 'مصدر خارجي: https://library.4talents.academy/assessment — يتطلب تسجيل الدخول لدى المصدر. يقدم نتيجة أولية وحزمة موسعة.',
            'rights_note' => 'يجري المستفيد المقياس لدى المصدر، ثم يقدم نتيجته داخل حسابه. لم تتوفر لنا نسخة الأسئلة ولا مفتاح التصحيح.',
        ]);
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

    private function tracks(): void
    {
        $defs = [
            'leaders' => ['مسار مرشحي قيادة النوادي', 'leaders', 'تأهيل مرشحي إدارة النوادي وقيادة المشاريع.', ['weeks' => '3-4'], [
                ['orientation', 'التهيئة والاكتشاف', 10, [['lesson', 'what-we-discover', 'وحدة: ما الذي نكتشفه؟'], ['lesson', 'talent-vs-skill', 'وحدة: الموهبة والمهارة'], ['external_result', 'talent-compass-4ti', 'تقديم نتيجة خارجية (بوصلة الموهبة)'], ['observation', null, 'تسجيل ملاحظة واقعية']], []],
                ['teams', 'فهم الأدوار وتكامل الفريق', 14, [['lesson', 'four-areas', 'وحدة: مجالات القوة الأربعة'], ['lesson', 'team-integration', 'وحدة: تكامل الفريق'], ['task', 'club-activity-analysis', 'مهمة: تحليل نشاط نادٍ']], ['orientation']],
                ['knowledge', 'اختبار المعرفة والحالتان العمليتان', 20, [['quiz', 'knowledge-basics', 'اختبار المعرفة'], ['task', 'case-leaders-1', 'حالة عملية (1)'], ['task', 'case-leaders-2', 'حالة عملية (2)']], ['teams']],
                ['review', 'مقابلة أو مراجعة موسعة وخطة التشغيل', 25, [['review', null, 'مراجعة موسعة من المرشد'], ['plan', null, 'خطة تشغيل مختصرة']], ['knowledge']],
                ['trial', 'تكليف تجريبي واعتماد بشري', 30, [['role_trial', null, 'تكليف تجريبي باعتماد بشري وموافقتك']], ['review']],
            ]],
            'team' => ['مسار الفريق التنفيذي', 'team', 'تأهيل أعضاء الإدارة والمسؤولين عن البرامج والتشغيل.', ['weeks' => '1-2'], [
                ['core', 'الجوهر المشترك', 4, [['lesson', 'what-we-discover', 'وحدة: ما الذي نكتشفه؟'], ['lesson', 'four-areas', 'وحدة: مجالات القوة الأربعة'], ['external_result', 'talent-compass-4ti', 'تقديم نتيجة خارجية']], []],
                ['role', 'متطلبات الدور والمعرفة', 8, [['lesson', 'role-trial', 'وحدة: تجربة الدور'], ['quiz', 'knowledge-basics', 'اختبار المعرفة'], ['task', 'role-trial-plan', 'مهمة: خطة تجربة دور']], ['core']],
                ['review', 'مراجعة الأداء', 11, [['review', null, 'مراجعة الأداء من المرشد']], ['role']],
                ['trial', 'تجربة دور وخطة مهارة', 14, [['plan', null, 'خطة مهارة'], ['role_trial', null, 'تجربة دور']], ['review']],
            ]],
            'beneficiaries' => ['مسار المستفيدين', 'beneficiaries', 'اكتشاف الاستعدادات وفرص الممارسة والخدمة.', ['days' => '5-7'], [
                ['intro', 'تهيئة مناسبة للعمر', 1, [['lesson', 'what-we-discover', 'وحدة: ما الذي نكتشفه؟'], ['lesson', 'evidence-before-judgment', 'وحدة: الشاهد قبل الحكم']], []],
                ['tool', 'الأداة والتأمل', 3, [['external_result', 'talent-compass-4ti', 'تقديم نتيجة الأداة المناسبة'], ['reflection', null, 'تأمل وملاحظة']], ['intro']],
                ['practice', 'اختبار قصير وتجربة نشاط', 5, [['quiz', 'knowledge-basics', 'اختبار قصير'], ['task', 'evidence-statement', 'تجربة: من «أنا قائد» إلى شاهد']], ['tool']],
                ['plan', 'خطة قصيرة وفرصة ممارسة', 7, [['plan', null, 'خطة قصيرة']], ['practice']],
            ]],
        ];
        foreach ($defs as $key => [$name, $aud, $desc, $cfg, $stages]) {
            $track = Track::firstOrCreate(['key' => $key], ['name' => $name, 'audience' => $aud, 'description' => $desc]);
            if ($track->current_version_id) {
                continue;
            }
            DB::transaction(function () use ($track, $cfg, $stages) {
                $v = TrackVersion::create(['track_id' => $track->id, 'version' => 1, 'status' => 'published', 'config' => $cfg + ['note' => 'مدد تشغيلية أولية وليست قواعد علمية منسوبة للدكتور'], 'published_at' => now()]);
                $map = [];
                foreach ($stages as $i => [$skey, $sname, $due, $reqs, $pre]) {
                    $st = Stage::create(['track_version_id' => $v->id, 'position' => $i + 1, 'key' => $skey, 'name' => $sname, 'due_days' => $due]);
                    $map[$skey] = $st->id;
                    foreach ($reqs as $j => [$type, $ref, $title]) {
                        StageRequirement::create(['stage_id' => $st->id, 'type' => $type, 'ref_key' => $ref, 'title' => $title, 'required' => true, 'position' => $j + 1, 'params' => $type === 'external_result' ? ['requires_review' => false] : null]);
                    }
                    foreach ($pre as $p) {
                        DB::table('stage_prerequisites')->insert(['stage_id' => $st->id, 'requires_stage_id' => $map[$p]]);
                    }
                }
                $track->update(['current_version_id' => $v->id]);
            });
        }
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
            ['برنامج الممارس المعتمد في اكتشاف نقاط القوة الفطرية', 'https://ip3.lovable.app/', 'reference', 'approved', 'برنامج مستقل لتأهيل الممارس واعتماده؛ شهادة الإتمام داخل مكامن لا تمنح اعتماد ممارس.'],
            ['المكتبة ومقياس بوصلة الموهبة (4Talents)', 'https://library.4talents.academy/assessment', 'reference', 'approved', 'يقدم نتيجة أولية وحزمة موسعة، ويتطلب بدء المقياس تسجيل الدخول.'],
            ['فهرس البرامج التدريبية (4Talents)', 'https://learn.4talents.academy/all-sections/courses', 'reference', 'approved', 'مرجع للبرامج التدريبية.'],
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
