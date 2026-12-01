<?php

namespace App\Support;

use App\Models\Quiz;
use App\Services\AutomationEngine;

/**
 * تعريف موارد الإدارة العامة. كل مورد: نموذج، حقول، أدوار مسموحة. يستخدمه ResourceController للقائمة والإنشاء والتعديل والحذف.
 * أنواع الحقول: text, textarea, number, select, checkbox, json, lines, richtext.
 */
final class ResourceRegistry
{
    private const ADMIN = [Role::PLATFORM_ADMIN];
    private const EDIT = [Role::PLATFORM_ADMIN, Role::CONTENT_EDITOR, Role::METHODOLOGY];
    private const METH = [Role::PLATFORM_ADMIN, Role::METHODOLOGY];

    private static function opt(array $m): array
    {
        return collect($m)->map(fn ($l, $v) => ['value' => (string) $v, 'label' => $l])->values()->all();
    }

    public static function all(): array
    {
        $status = self::opt(['draft' => 'مسودة', 'in_review' => 'قيد المراجعة', 'published' => 'منشور']);

        return [
            'clubs' => ['title' => 'الأندية', 'model' => \App\Models\Club::class, 'roles' => self::ADMIN, 'columns' => ['name', 'city', 'status'],
                'fields' => [
                    ['name' => 'name', 'label' => 'اسم النادي', 'type' => 'text', 'rules' => 'required|string|max:160'],
                    ['name' => 'slug', 'label' => 'المعرف (لاتيني)', 'type' => 'text', 'rules' => 'required|alpha_dash|max:80'],
                    ['name' => 'city', 'label' => 'المدينة', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => self::opt(['active' => 'نشط', 'paused' => 'موقوف']), 'rules' => 'required|in:active,paused'],
                ],
                'defaults' => fn () => ['association_id' => \App\Models\Association::value('id')]],
            'units' => ['title' => 'المحتوى والدروس', 'model' => \App\Models\ContentUnit::class, 'roles' => self::EDIT, 'columns' => ['lesson_no', 'title', 'status', 'version', 'minutes'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'lesson_no', 'label' => 'رقم الدرس', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:999'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'objective', 'label' => 'الهدف', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'minutes', 'label' => 'الوقت التقريبي (دقيقة)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:600'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => $status, 'rules' => 'required|in:draft,in_review,published,archived'],
                    ['name' => 'is_public', 'label' => 'مقروء في المكتبة العامة', 'type' => 'checkbox', 'rules' => 'boolean'],
                    ['name' => 'body', 'label' => 'نص الدرس (HTML بسيط: p, h3, ul, ol, table …؛ يُنقّى تلقائيًا)', 'type' => 'richtext', 'rules' => 'nullable|string|max:60000'],
                    ['name' => 'example', 'label' => 'المثال', 'type' => 'textarea', 'rules' => 'nullable|string|max:3000'],
                    ['name' => 'activity_prompt', 'label' => 'التطبيق / النشاط', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
                    ['name' => 'comprehension', 'label' => 'سؤال الاستيعاب', 'type' => 'comprehension', 'rules' => 'nullable'],
                    ['name' => 'completion_method', 'label' => 'طريقة الإكمال', 'type' => 'select', 'options' => self::opt(['comprehension' => 'سؤال استيعاب', 'reflection' => 'تأمل مكتوب']), 'rules' => 'required|in:reflection,comprehension'],
                    ['name' => 'kind', 'label' => 'النوع', 'type' => 'select', 'options' => self::opt(['text' => 'نص', 'video' => 'فيديو', 'audio' => 'صوت', 'file' => 'ملف', 'link' => 'رابط']), 'rules' => 'required|in:text,video,audio,file,link'],
                    ['name' => 'media_url', 'label' => 'رابط الوسائط (http/https عام) — أضف وسائط حقوقها متاحة فقط', 'type' => 'text', 'rules' => 'nullable|url|max:500'],
                    ['name' => 'accessibility_alt', 'label' => 'بديل الوصول (نص بديل/نص مكتوب)', 'type' => 'textarea', 'rules' => 'nullable|string|max:3000'],
                    ['name' => 'source', 'label' => 'المصدر', 'type' => 'text', 'rules' => 'nullable|string|max:300'],
                    ['name' => 'rights', 'label' => 'حقوق الاستخدام', 'type' => 'text', 'rules' => 'nullable|string|max:300'],
                    ['name' => 'position', 'label' => 'الترتيب', 'type' => 'number', 'rules' => 'required|integer|min:0|max:999'],
                ],
                'before' => function (array $d, ?object $old): array {
                    $d['body'] = Html::clean($d['body'] ?? '');
                    $d['media_url'] = Html::safeUrl($d['media_url'] ?? null);
                    if (($d['completion_method'] ?? '') === 'comprehension') {
                        $c = $d['comprehension'] ?? [];
                        abort_if(blank($c['question'] ?? null) || count($c['options'] ?? []) < 2 || blank($c['correct'] ?? null) || ! collect($c['options'])->pluck('key')->contains($c['correct']), 422, 'سؤال الاستيعاب يحتاج نصًا وخيارين على الأقل وإجابة صحيحة موجودة بينها.');
                    }
                    if ($old && ($old->body !== $d['body'] || $old->title !== $d['title'])) {
                        $d['version'] = $old->version + 1; // تغيير جوهري = إصدار جديد
                    }

                    return $d;
                }],
            'bank_questions' => ['title' => 'بنك الأسئلة', 'model' => \App\Models\BankQuestion::class, 'roles' => self::EDIT, 'columns' => ['lesson_key', 'topic', 'text', 'status', 'version'],
                'fields' => [
                    ['name' => 'lesson_key', 'label' => 'الدرس المرتبط', 'type' => 'select', 'options_from' => [\App\Models\ContentUnit::class, 'title', 'key'], 'rules' => 'nullable|exists:content_units,key'],
                    ['name' => 'topic', 'label' => 'الموضوع', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                    ['name' => 'text', 'label' => 'نص السؤال', 'type' => 'textarea', 'rules' => 'required|string|max:800'],
                    ['name' => 'options', 'label' => 'الخيارات', 'type' => 'options', 'rules' => 'required'],
                    ['name' => 'correct_key', 'label' => 'مفتاح الإجابة الصحيحة (أحد مفاتيح الخيارات)', 'type' => 'text', 'rules' => 'required|string|max:16'],
                    ['name' => 'explanation', 'label' => 'التفسير التعليمي', 'type' => 'textarea', 'rules' => 'required|string|max:1000'],
                    ['name' => 'difficulty', 'label' => 'الصعوبة', 'type' => 'select', 'options' => self::opt(['easy' => 'سهل', 'medium' => 'متوسط', 'hard' => 'صعب']), 'rules' => 'required|in:easy,medium,hard'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => self::opt(['draft' => 'مسودة', 'published' => 'منشور', 'archived' => 'مؤرشف']), 'rules' => 'required|in:draft,published,archived'],
                    ['name' => 'source', 'label' => 'المصدر التعليمي', 'type' => 'text', 'rules' => 'nullable|string|max:200'],
                ],
                'before' => function (array $d, ?object $old): array {
                    $keys = collect($d['options'] ?? [])->pluck('key')->map('strval');
                    abort_if($keys->count() < 2 || $keys->count() !== $keys->unique()->count() || ! $keys->contains((string) $d['correct_key']), 422, 'يلزم خياران على الأقل بمفاتيح غير مكررة، ومفتاح صحيح موجود بينها.');
                    if ($old && ($old->text !== $d['text'] || $old->correct_key !== $d['correct_key'])) {
                        $d['version'] = $old->version + 1;
                    }

                    return $d;
                }],
            'quizzes' => ['title' => 'الاختبارات المعرفية', 'model' => Quiz::class, 'roles' => self::EDIT, 'columns' => ['title', 'mode', 'pick_count', 'pass_percent', 'status'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'description', 'label' => 'الوصف', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
                    ['name' => 'mode', 'label' => 'مصدر الأسئلة', 'type' => 'select', 'options' => self::opt(['bank' => 'سحب متوازن من بنك الأسئلة', 'fixed' => 'أسئلة ثابتة (من «أسئلة الاختبارات»)']), 'rules' => 'required|in:bank,fixed'],
                    ['name' => 'pick_count', 'label' => 'عدد الأسئلة المسحوبة', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:100'],
                    ['name' => 'pool_lessons', 'label' => 'حصر البنك بدروس معينة (مفتاح درس في كل سطر؛ فارغ = كل البنك)', 'type' => 'lines', 'rules' => 'nullable'],
                    ['name' => 'pass_percent', 'label' => 'درجة النجاح % (إعداد تشغيل محلي قابل للتعديل)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:100'],
                    ['name' => 'max_attempts', 'label' => 'أقصى عدد محاولات (فارغ = مفتوح)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:50'],
                    ['name' => 'practice_enabled', 'label' => 'تفعيل وضع التدريب (تفسير فوري غير مسجّل)', 'type' => 'checkbox', 'rules' => 'boolean'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => $status, 'rules' => 'required|in:draft,in_review,published'],
                ],
                'before' => function (array $d, ?object $old): array {
                    if (($d['mode'] ?? '') === 'bank') {
                        $pool = \App\Models\BankQuestion::where('status', 'published')->when($d['pool_lessons'] ?? null, fn ($q, $l) => $q->whereIn('lesson_key', $l))->count();
                        abort_if(($d['status'] ?? '') === 'published' && (! ($d['pick_count'] ?? 0) || $pool < $d['pick_count']), 422, "لا يمكن النشر: البنك المتاح ({$pool}) أقل من عدد الأسئلة المطلوب.");
                    } elseif (($d['status'] ?? '') === 'published') {
                        $ok = $old && $old->questions()->count() > 0 && $old->questions->every(fn ($q) => collect($q->options)->pluck('key')->contains($q->correct_key));
                        abort_unless($ok, 422, 'لا يمكن نشر اختبار ثابت بلا أسئلة صحيحة المفتاح.');
                    }

                    return $d;
                }],
            'quiz_questions' => ['title' => 'أسئلة الاختبارات', 'model' => \App\Models\QuizQuestion::class, 'roles' => self::EDIT, 'columns' => ['quiz_id', 'position', 'text'],
                'fields' => [
                    ['name' => 'quiz_id', 'label' => 'الاختبار', 'type' => 'select', 'options_from' => [Quiz::class, 'title'], 'rules' => 'required|exists:quizzes,id'],
                    ['name' => 'position', 'label' => 'الترتيب', 'type' => 'number', 'rules' => 'required|integer|min:1|max:200'],
                    ['name' => 'text', 'label' => 'نص السؤال', 'type' => 'textarea', 'rules' => 'required|string|max:800'],
                    ['name' => 'options', 'label' => 'الخيارات JSON [{key,label}]', 'type' => 'json', 'rules' => 'required'],
                    ['name' => 'correct_key', 'label' => 'مفتاح الإجابة الصحيحة', 'type' => 'text', 'rules' => 'required|string|max:16'],
                    ['name' => 'explanation', 'label' => 'التفسير', 'type' => 'textarea', 'rules' => 'required|string|max:1000'],
                    ['name' => 'source', 'label' => 'المصدر التعليمي', 'type' => 'text', 'rules' => 'required|string|max:300'],
                    ['name' => 'points', 'label' => 'الدرجة', 'type' => 'number', 'rules' => 'required|integer|min:1|max:20'],
                ],
                'before' => function (array $d): array {
                    $keys = collect($d['options'] ?? [])->pluck('key')->map('strval');
                    abort_if($keys->count() < 2 || ! $keys->contains((string) $d['correct_key']), 422, 'يلزم خياران على الأقل ومفتاح صحيح موجود بينهما.');

                    return $d;
                }],
            'tasks' => ['title' => 'المهمات التطبيقية', 'model' => \App\Models\Task::class, 'roles' => self::EDIT, 'columns' => ['title', 'kind'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'description', 'label' => 'الوصف', 'type' => 'textarea', 'rules' => 'required|string|max:4000'],
                    ['name' => 'kind', 'label' => 'النوع', 'type' => 'select', 'options' => self::opt(['applied' => 'تطبيقية', 'case_study' => 'حالة عملية', 'role_trial' => 'مهمة تجربة دور']), 'rules' => 'required|in:applied,case_study,role_trial'],
                    ['name' => 'criteria', 'label' => 'معايير النجاح (سطر لكل معيار)', 'type' => 'lines', 'rules' => 'nullable'],
                ]],
            'role_cards' => ['title' => 'بطاقات الأدوار (مختبر الأدوار)', 'model' => \App\Models\RoleCard::class, 'roles' => self::EDIT, 'columns' => ['position', 'name'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'name', 'label' => 'اسم الدور', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'purpose', 'label' => 'الغرض', 'type' => 'textarea', 'rules' => 'nullable|string|max:800'],
                    ['name' => 'duties', 'label' => 'المهام (سطر لكل مهمة)', 'type' => 'lines', 'rules' => 'nullable'],
                    ['name' => 'outputs', 'label' => 'المخرجات (سطر لكل مخرج)', 'type' => 'lines', 'rules' => 'nullable'],
                    ['name' => 'skills', 'label' => 'المهارات المطلوبة (سطر لكل مهارة)', 'type' => 'lines', 'rules' => 'nullable'],
                    ['name' => 'time_estimate', 'label' => 'الوقت', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['name' => 'authority', 'label' => 'الصلاحيات', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'supervisor', 'label' => 'المشرف', 'type' => 'text', 'rules' => 'nullable|string|max:160'],
                    ['name' => 'success_criteria', 'label' => 'معيار النجاح', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'support', 'label' => 'الدعم اللازم', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'guidance', 'label' => 'ارتباط إرشادي (ليس شرط استبعاد)', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'observation_items', 'label' => 'أرقام بنود بطاقة الملاحظة المرتبطة بالدور (رقم في كل سطر 1–10)', 'type' => 'lines', 'rules' => 'nullable'],
                    ['name' => 'position', 'label' => 'الترتيب', 'type' => 'number', 'rules' => 'required|integer|min:0|max:999'],
                ],
                'before' => function (array $d): array {
                    $d['observation_items'] = collect($d['observation_items'] ?? [])->map(fn ($x) => (int) $x)->filter(fn ($x) => $x >= 1 && $x <= 10)->values()->all();

                    return $d;
                }],
            'cert_templates' => ['title' => 'قوالب الشهادات', 'model' => \App\Models\CertificateTemplate::class, 'roles' => self::METH, 'columns' => ['title', 'kind', 'version', 'active'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'kind', 'label' => 'النوع', 'type' => 'select', 'options' => self::opt(['discovery' => 'إتمام رحلة الاكتشاف', 'program' => 'إتمام برنامج أو اختبار', 'role_trial' => 'إتمام تجربة دور']), 'rules' => 'required|in:discovery,program,role_trial'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'body_text', 'label' => 'نص الشهادة', 'type' => 'textarea', 'rules' => 'required|string|max:800'],
                    ['name' => 'issuer_name', 'label' => 'الجهة المصدرة', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'signatories', 'label' => 'الموقعون JSON [{name,title}]', 'type' => 'json', 'rules' => 'nullable'],
                    ['name' => 'conditions', 'label' => 'شروط الإصدار JSON {registration_completed, quiz_passed:[..], task_accepted:[..], role_trial_completed}', 'type' => 'json', 'rules' => 'nullable'],
                    ['name' => 'active', 'label' => 'مفعّل', 'type' => 'checkbox', 'rules' => 'boolean'],
                ],
                'before' => function (array $d, ?object $old): array {
                    $d['conditions'] ??= [];
                    if ($old && ($old->body_text !== $d['body_text'] || $old->title !== $d['title'])) {
                        $d['version'] = $old->version + 1;
                    }

                    return $d;
                }],
            'badges' => ['title' => 'الشارات', 'model' => \App\Models\Badge::class, 'roles' => self::EDIT, 'columns' => ['name', 'category'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:40'],
                    ['name' => 'name', 'label' => 'الاسم', 'type' => 'text', 'rules' => ['required', 'string', 'max:120', 'not_regex:/(أذكى|اذكى|smartest)/u']],
                    ['name' => 'category', 'label' => 'الفئة', 'type' => 'select', 'options' => self::opt(['application' => 'التطبيق', 'collaboration' => 'التعاون', 'service' => 'الخدمة', 'persistence' => 'الاستمرار', 'documented_improvement' => 'التحسن الموثق']), 'rules' => 'required|in:application,collaboration,service,persistence,documented_improvement'],
                    ['name' => 'criteria', 'label' => 'معيار المنح', 'type' => 'textarea', 'rules' => 'required|string|max:600'],
                ]],
            'automation' => ['title' => 'قواعد الأتمتة', 'model' => \App\Models\AutomationRule::class, 'roles' => self::ADMIN, 'columns' => ['name', 'event', 'action', 'enabled'],
                'fields' => [
                    ['name' => 'name', 'label' => 'الاسم', 'type' => 'text', 'rules' => 'required|string|max:160'],
                    ['name' => 'event', 'label' => 'الحدث', 'type' => 'select', 'options' => array_map(fn ($e) => ['value' => $e, 'label' => $e], AutomationEngine::EVENTS), 'rules' => 'required|in:'.implode(',', AutomationEngine::EVENTS)],
                    ['name' => 'conditions', 'label' => 'الشروط JSON {track_key: "leaders"}', 'type' => 'json', 'rules' => 'nullable'],
                    ['name' => 'action', 'label' => 'الإجراء (محدود: لا تعيين ولا تعديل نتيجة)', 'type' => 'select', 'options' => array_map(fn ($e) => ['value' => $e, 'label' => $e], AutomationEngine::ACTIONS), 'rules' => 'required|in:'.implode(',', AutomationEngine::ACTIONS)],
                    ['name' => 'params', 'label' => 'المعاملات JSON {title, body} أو {template_key}', 'type' => 'json', 'rules' => 'nullable'],
                    ['name' => 'delay_minutes', 'label' => 'المهلة (دقائق)', 'type' => 'number', 'rules' => 'required|integer|min:0|max:100000'],
                    ['name' => 'max_per_subject', 'label' => 'حد التكرار لكل شخص', 'type' => 'number', 'rules' => 'required|integer|min:1|max:10'],
                    ['name' => 'club_id', 'label' => 'النطاق (النادي، فارغ = كل الأندية)', 'type' => 'select', 'options_from' => [\App\Models\Club::class, 'name'], 'rules' => 'nullable|exists:clubs,id'],
                    ['name' => 'enabled', 'label' => 'مفعّلة', 'type' => 'checkbox', 'rules' => 'boolean'],
                ]],
            'knowledge' => ['title' => 'قاعدة معرفة المساعد', 'model' => \App\Models\KnowledgeSource::class, 'roles' => self::METH, 'columns' => ['title', 'source_label', 'approval_status', 'allowed_for_ai'],
                'fields' => [
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'source_label', 'label' => 'المصدر', 'type' => 'text', 'rules' => 'required|string|max:300'],
                    ['name' => 'page', 'label' => 'الصفحة', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                    ['name' => 'version', 'label' => 'الإصدار', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                    ['name' => 'approval_status', 'label' => 'حالة الاعتماد', 'type' => 'select', 'options' => self::opt(['pending' => 'بانتظار الاعتماد', 'approved' => 'معتمد']), 'rules' => 'required|in:pending,approved'],
                    ['name' => 'allowed_for_ai', 'label' => 'مسموح للمساعد', 'type' => 'checkbox', 'rules' => 'boolean'],
                    ['name' => 'body', 'label' => 'النص', 'type' => 'textarea', 'rules' => 'required|string|max:30000'],
                ],
                'before' => function (array $d): array {
                    $d['body'] = strip_tags($d['body']);
                    if (($d['approval_status'] ?? '') !== 'approved') {
                        $d['allowed_for_ai'] = false; // لا يُسمح لمادة غير معتمدة
                    }

                    return $d;
                }],
            'sources' => ['title' => 'سجل المصادر والفجوات المنهجية', 'model' => \App\Models\MethodSource::class, 'roles' => self::METH, 'columns' => ['title', 'kind', 'approval_status'],
                'fields' => [
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:300'],
                    ['name' => 'owner', 'label' => 'صاحب المصدر', 'type' => 'text', 'rules' => 'nullable|string|max:200'],
                    ['name' => 'url', 'label' => 'الرابط', 'type' => 'text', 'rules' => 'nullable|url|max:500'],
                    ['name' => 'kind', 'label' => 'النوع', 'type' => 'select', 'options' => self::opt(['reference' => 'مرجع', 'local_content' => 'محتوى محلي', 'gap' => 'فجوة منهجية']), 'rules' => 'required|in:reference,local_content,gap'],
                    ['name' => 'approval_status', 'label' => 'الحالة', 'type' => 'select', 'options' => self::opt(['pending' => 'بانتظار', 'approved' => 'معتمد', 'rejected' => 'مرفوض']), 'rules' => 'required|in:pending,approved,rejected'],
                    ['name' => 'access_status', 'label' => 'حالة الوصول', 'type' => 'select', 'options' => self::opt(['read' => 'قُرئت كاملة', 'partial' => 'قُرئ جزء', 'login_required' => 'تتطلب تسجيل دخول (لم تُقرأ)', 'unavailable' => 'غير متاحة']), 'rules' => 'nullable|in:read,partial,login_required,unavailable'],
                    ['name' => 'accessed_on', 'label' => 'تاريخ الاطلاع', 'type' => 'text', 'rules' => 'nullable|date'],
                    ['name' => 'notes', 'label' => 'ما قُرئ وما لم يُتح وما استُفيد منه', 'type' => 'textarea', 'rules' => 'nullable|string|max:3000'],
                ]],
            'pages' => ['title' => 'صفحات الموقع (المحتوى والترتيب والإظهار)', 'model' => \App\Models\SitePage::class, 'roles' => self::EDIT, 'columns' => ['slug', 'title', 'published'],
                'fields' => [
                    ['name' => 'slug', 'label' => 'المعرف (home, about, methodology, help, privacy, terms, accessibility)', 'type' => 'text', 'rules' => 'required|in:home,about,methodology,help,privacy,terms,accessibility'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'blocks', 'label' => 'الأقسام JSON (النوع، الترتيب order، الإظهار visible، العنوان، النص ...)', 'type' => 'json', 'rules' => 'required'],
                    ['name' => 'published', 'label' => 'منشورة', 'type' => 'checkbox', 'rules' => 'boolean'],
                ],
                'before' => function (array $d): array {
                    foreach ($d['blocks'] ?? [] as $i => $b) {
                        foreach (['text', 'title'] as $k) {
                            isset($b[$k]) && $d['blocks'][$i][$k] = strip_tags($b[$k]);
                        }
                    }

                    return $d;
                }],
        ];
    }

    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key];
    }
}
