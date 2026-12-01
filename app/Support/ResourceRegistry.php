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
            'units' => ['title' => 'وحدات التعلم', 'model' => \App\Models\ContentUnit::class, 'roles' => self::EDIT, 'columns' => ['title', 'status', 'version', 'minutes'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'objective', 'label' => 'الهدف', 'type' => 'textarea', 'rules' => 'nullable|string|max:600'],
                    ['name' => 'minutes', 'label' => 'الوقت التقريبي (دقيقة)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:600'],
                    ['name' => 'source', 'label' => 'المصدر', 'type' => 'text', 'rules' => 'nullable|string|max:300'],
                    ['name' => 'rights', 'label' => 'حقوق الاستخدام', 'type' => 'text', 'rules' => 'nullable|string|max:300'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => $status, 'rules' => 'required|in:draft,in_review,published'],
                    ['name' => 'kind', 'label' => 'النوع', 'type' => 'select', 'options' => self::opt(['text' => 'نص', 'video' => 'فيديو', 'audio' => 'صوت', 'file' => 'ملف', 'link' => 'رابط']), 'rules' => 'required|in:text,video,audio,file,link'],
                    ['name' => 'body', 'label' => 'المحتوى (يُنقّى تلقائيًا)', 'type' => 'richtext', 'rules' => 'nullable|string|max:60000'],
                    ['name' => 'media_url', 'label' => 'رابط الوسائط (http/https عام)', 'type' => 'text', 'rules' => 'nullable|url|max:500'],
                    ['name' => 'accessibility_alt', 'label' => 'بديل الوصول (نص بديل/نص مكتوب)', 'type' => 'textarea', 'rules' => 'required_unless:kind,text|nullable|string|max:3000'],
                    ['name' => 'activity_prompt', 'label' => 'النشاط', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
                    ['name' => 'completion_method', 'label' => 'طريقة الإكمال', 'type' => 'select', 'options' => self::opt(['reflection' => 'تأمل مكتوب', 'comprehension' => 'سؤال استيعاب']), 'rules' => 'required|in:reflection,comprehension'],
                    ['name' => 'comprehension', 'label' => 'سؤال الاستيعاب JSON {question, options:[{key,label}], correct}', 'type' => 'json', 'rules' => 'nullable'],
                    ['name' => 'position', 'label' => 'الترتيب', 'type' => 'number', 'rules' => 'required|integer|min:0|max:999'],
                ],
                'before' => function (array $d, ?object $old): array {
                    $d['body'] = Html::clean($d['body'] ?? '');
                    $d['media_url'] = Html::safeUrl($d['media_url'] ?? null);
                    if (($d['completion_method'] ?? '') === 'comprehension' && empty($d['comprehension']['correct'])) {
                        abort(422, 'سؤال الاستيعاب يحتاج إجابة صحيحة.');
                    }
                    if ($old && ($old->body !== $d['body'] || $old->title !== $d['title'])) {
                        $d['version'] = $old->version + 1; // تغيير جوهري = إصدار جديد
                    }

                    return $d;
                }],
            'quizzes' => ['title' => 'اختبارات المعرفة', 'model' => Quiz::class, 'roles' => self::EDIT, 'columns' => ['title', 'status', 'pass_percent'],
                'fields' => [
                    ['name' => 'key', 'label' => 'المعرف', 'type' => 'text', 'rules' => 'required|alpha_dash|max:48'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'pass_percent', 'label' => 'درجة النجاح % (إعداد تشغيل محلي قابل للتعديل)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:100'],
                    ['name' => 'max_attempts', 'label' => 'أقصى عدد محاولات (اتركه فارغًا للإعادة المفتوحة)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:50'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => $status, 'rules' => 'required|in:draft,in_review,published'],
                ],
                'before' => function (array $d, ?object $old): array {
                    if (($d['status'] ?? '') === 'published') {
                        $ok = $old && $old->questions()->count() > 0 && $old->questions->every(fn ($q) => collect($q->options)->pluck('key')->contains($q->correct_key));
                        abort_unless($ok, 422, 'لا يمكن نشر اختبار بلا أسئلة صحيحة المفتاح.');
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
                    ['name' => 'position', 'label' => 'الترتيب', 'type' => 'number', 'rules' => 'required|integer|min:0|max:999'],
                ]],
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
            'competitions' => ['title' => 'المسابقات', 'model' => \App\Models\Competition::class, 'roles' => self::EDIT, 'columns' => ['title', 'status', 'starts_at', 'ends_at'],
                'fields' => [
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'rules', 'label' => 'قواعد المشاركة', 'type' => 'textarea', 'rules' => 'nullable|string|max:3000'],
                    ['name' => 'starts_at', 'label' => 'البداية (YYYY-MM-DD HH:MM)', 'type' => 'text', 'rules' => 'nullable|date'],
                    ['name' => 'ends_at', 'label' => 'النهاية', 'type' => 'text', 'rules' => 'nullable|date|after:starts_at'],
                    ['name' => 'max_attempts', 'label' => 'أقصى عدد محاولات', 'type' => 'number', 'rules' => 'required|integer|min:1|max:20'],
                    ['name' => 'tiebreak', 'label' => 'التعادل', 'type' => 'select', 'options' => self::opt(['earliest' => 'الأسبق', 'shared' => 'مشاركة المركز']), 'rules' => 'required|in:earliest,shared'],
                    ['name' => 'leaderboard_enabled', 'label' => 'لوحة ترتيب اختيارية', 'type' => 'checkbox', 'rules' => 'boolean'],
                    ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => self::opt(['draft' => 'مسودة', 'open' => 'مفتوحة', 'closed' => 'مغلقة']), 'rules' => 'required|in:draft,open,closed'],
                ]],
            'challenges' => ['title' => 'تحديات المسابقات', 'model' => \App\Models\CompetitionChallenge::class, 'roles' => self::EDIT, 'columns' => ['competition_id', 'title', 'points'],
                'fields' => [
                    ['name' => 'competition_id', 'label' => 'المسابقة', 'type' => 'select', 'options_from' => [\App\Models\Competition::class, 'title'], 'rules' => 'required|exists:competitions,id'],
                    ['name' => 'title', 'label' => 'العنوان', 'type' => 'text', 'rules' => 'required|string|max:200'],
                    ['name' => 'description', 'label' => 'الوصف', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
                    ['name' => 'points', 'label' => 'النقاط', 'type' => 'number', 'rules' => 'required|integer|min:1|max:1000'],
                    ['name' => 'requires_evidence_review', 'label' => 'يتطلب مراجعة دليل', 'type' => 'checkbox', 'rules' => 'boolean'],
                ]],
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
                    ['name' => 'notes', 'label' => 'ملاحظات', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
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
