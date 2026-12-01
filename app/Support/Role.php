<?php

namespace App\Support;

/** أدوار المنصة. «مرشح قائد» نوع مشاركة (مسار) وليس دورًا إداريًا. */
final class Role
{
    public const PLATFORM_ADMIN = 'platform_admin';
    public const METHODOLOGY = 'methodology_officer';
    public const CLUB_MANAGER = 'club_manager';
    public const PRACTITIONER = 'practitioner';
    public const CONTENT_EDITOR = 'content_editor';
    public const EVALUATOR = 'task_evaluator';
    public const BENEFICIARY = 'beneficiary';
    public const GUARDIAN = 'guardian';
    public const SUPPORT = 'tech_support';

    /** أدوار عامة على مستوى الجمعية (club_id = null) */
    public const GLOBAL = [self::PLATFORM_ADMIN, self::METHODOLOGY, self::CONTENT_EDITOR, self::SUPPORT];

    /** أدوار تتطلب MFA حيث يتاح */
    public const STAFF = [self::PLATFORM_ADMIN, self::METHODOLOGY, self::CLUB_MANAGER, self::SUPPORT];

    public const LABELS = [
        self::PLATFORM_ADMIN => 'مدير المنصة',
        self::METHODOLOGY => 'مسؤول المنهجية',
        self::CLUB_MANAGER => 'مدير النادي',
        self::PRACTITIONER => 'الممارس / المرشد',
        self::CONTENT_EDITOR => 'محرر المحتوى',
        self::EVALUATOR => 'مقيّم المهمة',
        self::BENEFICIARY => 'المستفيد',
        self::GUARDIAN => 'ولي الأمر',
        self::SUPPORT => 'الدعم التقني',
    ];

    public static function all(): array
    {
        return array_keys(self::LABELS);
    }
}
