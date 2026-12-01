<?php

return [
    'name' => 'مَكامِن',
    'name_en' => 'MAKAMIN',
    'tagline' => 'اكتشف قوتك، واصنع أثرك',
    'association' => 'جمعية التنمية الإيجابية',
    'owner' => 'محمد سعد الغامدي',
    'owner_title' => 'فكرة وابتكار النموذج التطبيقي وإدارة المنصة',
    'methodology_note' => 'تستند المرجعية المنهجية إلى أعمال الدكتور رضا الحديثي في اكتشاف نقاط القوة الفطرية والذكاءات الأربعة.',

    // وضع العرض: يسمح بحسابات توضيحية وتصحيح مصطنع. يجب إغلاقه في الإنتاج الحقيقي.
    'demo_mode' => (bool) env('MAKAMIN_DEMO_MODE', false),
    'require_mfa_for_staff' => (bool) env('MAKAMIN_REQUIRE_MFA', true),
    'display_timezone' => 'Asia/Riyadh',

    // نقطة الدخول للجدولة عبر HTTP حين لا يتاح cron بسهولة (مفتاح سري في .env)
    'cron_token' => env('MAKAMIN_CRON_TOKEN'),

    'uploads' => [
        'max_kb' => 5120,
        'mimes' => ['pdf', 'png', 'jpg', 'jpeg', 'docx', 'txt'],
    ],

    'ai' => [
        // لا مزود افتراضي: لا يظهر المساعد «متصلًا» دون مزود مربوط وفعلي.
        'provider' => env('MAKAMIN_AI_PROVIDER'),         // anthropic | null
        'api_key' => env('MAKAMIN_AI_KEY'),
        'model' => env('MAKAMIN_AI_MODEL'),
        'hourly_limit_per_user' => (int) env('MAKAMIN_AI_HOURLY_LIMIT', 20),
        'daily_limit_total' => (int) env('MAKAMIN_AI_DAILY_LIMIT', 500),
    ],
];
