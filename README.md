# مَكامِن | MAKAMIN — منصة اكتشاف القوة وتفعيل الأدوار

«اكتشف قوتك، واصنع أثرك». تحت مظلة **جمعية التنمية الإيجابية**.
فكرة وابتكار النموذج التطبيقي وإدارة المنصة: **محمد سعد الغامدي**.
تستند المرجعية المنهجية إلى أعمال الدكتور رضا الحديثي في اكتشاف نقاط القوة الفطرية والذكاءات الأربعة. الجهة المرجعية لمنتجات المقياس والتدريب: أكاديمية 4Talents. لا تدّعي المنصة إشرافًا علميًا أو شراكة أو اعتمادًا رسميًا.

## المكدس
Laravel 12 (PHP ≥ 8.2) · MariaDB/MySQL (يعمل أيضًا على SQLite وPostgreSQL) · React 19 + TypeScript عبر Inertia 2 · Tailwind 4 · mPDF (PDF عربي) · TOTP للمصادقة الثنائية.

## التشغيل المحلي
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# اضبط DB_* (أو DB_CONNECTION=sqlite مع ملف فارغ)، ثم:
php artisan migrate --seed --seeder=DemoSeeder     # بيانات توضيحية (MAKAMIN_DEMO_MODE=true)
npm run build   # أو npm run dev
php artisan serve
```
بيانات دخول العرض تُكتب في `storage/app/private/demo-credentials.txt`.

## الاختبارات
```bash
php artisan test            # 38 اختبارًا (SQLite)
DB_CONNECTION=mysql DB_DATABASE=… php artisan test   # على MariaDB
```

## الوثائق (`docs/`)
`DELIVERY_REPORT.md` تقرير التسليم الصادق · `ASSUMPTIONS_AND_GAPS.md` · `PERMISSIONS.md` · `INTEGRATIONS.md` · `DEPLOYMENT.md` · `GUIDES.md` · `BRAND.md` · `DEMO_SCENARIO.md`
