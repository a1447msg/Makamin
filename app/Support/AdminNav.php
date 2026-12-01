<?php

namespace App\Support;

use App\Models\User;

/** قائمة لوحة الجمعية: 20 قسمًا تشغيليًا مجمعة، تُرشَّح بحسب دور المستخدم. إدارة الصفحة التسويقية منفصلة في مجموعتها. */
final class AdminNav
{
    private const OPS = [Role::PLATFORM_ADMIN, Role::METHODOLOGY];
    private const CONTENT = [Role::PLATFORM_ADMIN, Role::METHODOLOGY, Role::CONTENT_EDITOR];

    public static function groups(): array
    {
        return [
            ['title' => 'نظرة عامة', 'items' => [['الرئيسية', '/admin', 'home', self::CONTENT + [3 => Role::SUPPORT]]]],
            ['title' => 'تشغيل البرنامج', 'items' => [
                ['الأندية وتصنيفاتها', '/admin/clubs', 'building', self::OPS], ['الدفعات والمجموعات', '/admin/cohorts', 'users', self::OPS], ['المستفيدون والتسجيلات', '/admin/participants', 'user', self::OPS],
                ['المسارات والرحلات', '/admin/tracks', 'route', self::OPS], ['نماذج التسجيل', '/admin/forms', 'form', self::OPS]]],
            ['title' => 'المحتوى والتقييم', 'items' => [
                ['المقاييس والاستبانات', '/admin/instruments', 'scale', self::OPS], ['بنك الأسئلة', '/admin/r/bank_questions', 'bank', self::CONTENT], ['المحتوى والدروس', '/admin/r/units', 'book', self::CONTENT],
                ['الاختبارات المعرفية', '/admin/r/quizzes', 'check', self::CONTENT], ['المسابقات والتحديات', '/admin/competitions', 'trophy', self::OPS], ['المهام والتقييمات', '/admin/tasks', 'task', self::CONTENT]]],
            ['title' => 'الأدوار والنتائج', 'items' => [
                ['مختبر الأدوار', '/admin/r/role_cards', 'lab', self::CONTENT], ['التقارير والنتائج', '/admin/results', 'chart', self::OPS], ['الخطط والمتابعات', '/admin/plans', 'plan', self::OPS],
                ['الشارات والشهادات', '/admin/certificates', 'badge', self::OPS]]],
            ['title' => 'الإدارة والحوكمة', 'items' => [
                ['المرشدون والصلاحيات', '/admin/users', 'key', [Role::PLATFORM_ADMIN]], ['الإشعارات والأتمتة', '/admin/r/automation', 'bell', [Role::PLATFORM_ADMIN]],
                ['المصادر والمراجعة المنهجية', '/admin/r/sources', 'source', self::OPS], ['الإعدادات وصحة النظام', '/admin/health', 'gear', [Role::PLATFORM_ADMIN, Role::SUPPORT]]]],
            ['title' => 'الموقع التعريفي (منفصل)', 'items' => [['إدارة الموقع والهوية', '/admin/r/pages', 'globe', self::CONTENT]]],
        ];
    }

    /** @return array<int,array{title:string,items:array}> */
    public static function for(User $u): array
    {
        $out = [];
        foreach (self::groups() as $g) {
            $items = [];
            foreach ($g['items'] as [$label, $href, $icon, $roles]) {
                if (Access::hasGlobal($u, $roles)) {
                    $items[] = ['label' => $label, 'href' => $href, 'icon' => $icon];
                }
            }
            if ($items) {
                $out[] = ['title' => $g['title'], 'items' => $items];
            }
        }

        return $out;
    }
}
