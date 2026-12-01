# النشر والتشغيل والنسخ والاستعادة

## متطلبات الاستضافة
PHP ≥ 8.2 مع mbstring وopenssl وpdo_mysql وzip وfileinfo وtokenizer وxml وctype وcurl · MariaDB/MySQL · HTTPS · إمكانية تشغيل cron (أو استدعاء `/_cron/{token}` من خدمة خارجية) · تخزين خاص خارج مجلد الويب.

## بنية الملفات على cPanel (كما نُشر في `makamin.azzam.cc`)
```
~/makamin/public      ← جذر النطاق الفرعي (index.php + .htaccess + build/ + brand/)
~/makamin_app         ← التطبيق (vendor، .env، storage) خارج مجلد الويب
```
`tools/build-release.sh` يبني `dist/makamin-release.zip` (بلا حزم التطوير ولا الأسرار) وبصمته SHA-256.
`tools/install.php.tpl` مثبّت لمرة واحدة: يتحقق من البصمة، يفك الضغط، ينسخ الأصول، يشغّل المهاجرات والبذور، ثم يحذف نفسه.

## الإعداد (.env) — انظر `.env.example`
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`
- `MAKAMIN_DEMO_MODE=false` في التشغيل الحقيقي (يمنع الأداة المصطنعة والحسابات التوضيحية).
- `MAKAMIN_REQUIRE_MFA=true` (MFA إلزامي للأدوار الإدارية).
- بريد حقيقي: `MAIL_MAILER=smtp` مع مزود موثق، وإلا تُسجَّل الرسائل في السجل فقط.

## HTTPS
أصدر شهادة للنطاق (Let's Encrypt/AutoSSL من لوحة الاستضافة). ملف `.htaccess` يحوّل إلى HTTPS ويضيف HSTS وترويسات الأمان، وملفات الجلسة `Secure`.

## الجدولة والمهام
يلزم جدولة كل دقيقة: `* * * * * php ~/makamin_app/artisan schedule:run`
(أو استدعاء `GET https://النطاق/_cron/{MAKAMIN_CRON_TOKEN}` كل دقيقة). تنفذ الجدولة: مهام الأتمتة المؤجلة والتذكيرات (5 دقائق) والنسخ الاحتياطي اليومي (02:30). الطوابير `sync` في الاستضافة المشتركة (لا عمال دائمون).

## النسخ الاحتياطي والاستعادة
```bash
php artisan makamin:backup                      # → storage/app/backups/makamin-YYYYMMDD-HHMMSS.zip
php artisan migrate:fresh --force               # قاعدة فارغة
php artisan makamin:restore storage/app/backups/…zip
```
النسخة NDJSON لكل جدول + الملفات الخاصة، **بلا .env ولا مفاتيح**. تحقق منها اختبار آلي (`BackupRestoreTest`). احفظ نسخة خارج الخادم وجرّب الاستعادة دوريًا. احفظ `.env` (مفتاح التطبيق) منفصلًا بأمان.

## المراقبة
صفحة «صحة النظام» في لوحة الجمعية تعرض ما يُقاس فعلًا: اتصال القاعدة، المهام المعلقة والفاشلة، آخر تشغيل للجدولة، قابلية الكتابة، المساحة الحرة، حجم السجل، آخر نسخة احتياطية، مشغل البريد، حالة مزود الذكاء. نقطة `/up` للفحص الخارجي.

## الفصل بين العرض والإنتاج
بيئة العرض (`MAKAMIN_DEMO_MODE=true`) مستقلة وموسومة «بيانات توضيحية». للإنتاج الحقيقي أنشئ قاعدة ونطاقًا مستقلين بوضع `false`، ثم `php artisan db:seed --class=BaselineSeeder` وأنشئ مدير المنصة بدعوة (انظر أدناه).

## إنشاء أول مدير في بيئة حقيقية
أنشئ سجل دعوة بدور `platform_admin` بالأمر `php artisan tinker` (`App\Models\Invitation::create([...])` مع `token_hash = hash('sha256', $token)`) ثم افتح `/invite/{token}`. بعدها تُصدر بقية الأدوار من لوحة الجمعية.
