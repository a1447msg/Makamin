<?php
/**
 * مثبّت مَكامِن لمرة واحدة. يُحذف تلقائيًا بعد النجاح.
 * يحمّل الحزمة، ويتحقق من SHA-256، ويفكها خارج مجلد الويب، ثم يشغّل المهاجرات والبذور.
 * لا يلمس أي موقع أو مجلد خارج makamin / makamin_app.
 */
$EXPECT_SHA = '__SHA__';
$ZIP_URL = '__URL__';
$TOKEN = '__TOKEN__';

if (! hash_equals($TOKEN, (string) ($_GET['t'] ?? ''))) { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(900); @ini_set('memory_limit', '768M'); @ini_set('display_errors', '1'); error_reporting(E_ALL);
ob_implicit_flush(true);
function say($m) { echo $m."\n"; @flush(); }
function fail($m) { say("✗ $m"); exit(1); }

$docroot = __DIR__;                       // ~/makamin/public
$home = dirname($docroot, 2);             // ~
$app = $home.'/makamin_app';
$zip = $home.'/makamin_release.zip';
say('== مكامن: التثبيت ==');
say('PHP '.PHP_VERSION.' | '.php_sapi_name());
if (version_compare(PHP_VERSION, '8.2.0', '<')) fail('يلزم PHP 8.2 أو أحدث.');
$need = ['mbstring', 'openssl', 'pdo_mysql', 'zip', 'json', 'ctype', 'fileinfo', 'tokenizer', 'xml', 'dom', 'curl'];
$missing = array_filter($need, fn ($e) => ! extension_loaded($e));
say('الإضافات: '.($missing ? 'ناقصة: '.implode(', ', $missing) : 'كاملة'));
foreach (['mbstring', 'openssl', 'pdo_mysql', 'zip', 'fileinfo', 'tokenizer', 'xml', 'ctype'] as $hard) { if (! extension_loaded($hard)) fail("إضافة PHP مطلوبة غير متوفرة: $hard"); }
if (! is_file($app.'/.env')) fail('ملف .env غير موجود في '.basename($app).' — يُنشأ قبل التثبيت.');

// 1) تنزيل
say('1) تنزيل الحزمة…');
$ok = false;
if (extension_loaded('curl')) {
    $fh = fopen($zip, 'wb'); $ch = curl_init($ZIP_URL);
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 600, CURLOPT_CONNECTTIMEOUT => 30, CURLOPT_USERAGENT => 'makamin-installer']);
    $ok = curl_exec($ch) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200; $err = curl_error($ch); curl_close($ch); fclose($fh);
}
if (! $ok && ini_get('allow_url_fopen')) { $ok = @copy($ZIP_URL, $zip); }
if (! $ok || ! is_file($zip)) fail('تعذر تنزيل الحزمة من '.$ZIP_URL.' ('.($err ?? 'خطأ').').');
say('   الحجم: '.round(filesize($zip) / 1048576, 1).' ميغابايت');
$got = hash_file('sha256', $zip);
if (! hash_equals($EXPECT_SHA, $got)) { @unlink($zip); fail("بصمة SHA-256 لا تطابق (المتوقع $EXPECT_SHA، الفعلي $got). أُلغي التثبيت."); }
say('   ✓ البصمة مطابقة');

// 2) فك الضغط
say('2) فك الضغط إلى makamin_app…');
@mkdir($app, 0755, true);
$z = new ZipArchive();
if ($z->open($zip) !== true) fail('تعذر فتح الحزمة.');
if (! $z->extractTo($app)) fail('تعذر فك الضغط.');
$z->close();
foreach (['storage', 'storage/app', 'storage/app/private', 'storage/app/public', 'storage/framework', 'storage/framework/cache', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $d) {
    @mkdir("$app/$d", 0775, true); @chmod("$app/$d", 0775);
}
say('   ✓');

// 3) الأصول العامة داخل مجلد الويب
say('3) نسخ الأصول العامة…');
function rcopy($s, $d) {
    if (is_dir($s)) { @mkdir($d, 0755, true); foreach (scandir($s) as $f) { if ($f === '.' || $f === '..') continue; rcopy("$s/$f", "$d/$f"); } }
    else { copy($s, $d); }
}
foreach (['build', 'brand', 'favicon.svg', 'robots.txt'] as $p) { if (file_exists("$app/public/$p")) rcopy("$app/public/$p", "$docroot/$p"); }
file_put_contents($docroot.'/index.php', <<<'PHP'
<?php
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
$appPath = dirname(__DIR__, 2).'/makamin_app';
if (file_exists($maintenance = $appPath.'/storage/framework/maintenance.php')) { require $maintenance; }
require $appPath.'/vendor/autoload.php';
$app = require_once $appPath.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
PHP);
file_put_contents($docroot.'/.htaccess', <<<'HT'
Options -Indexes -MultiViews
DirectoryIndex index.php
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteCond %{REQUEST_URI} !^/\.well-known/
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
<FilesMatch "^\.(?!well-known)|\.(env|log|sql|bak|zip|enc)$">
    Require all denied
</FilesMatch>
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set Strict-Transport-Security "max-age=31536000"
</IfModule>
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 30 days"
    ExpiresByType application/javascript "access plus 30 days"
    ExpiresByType font/woff2 "access plus 30 days"
</IfModule>
HT);
say('   ✓');

// 4) المهاجرات والبذور
say('4) تشغيل المهاجرات والبذور…');
chdir($app);
require $app.'/vendor/autoload.php';
$laravel = require $app.'/bootstrap/app.php';
$laravel->usePublicPath($docroot);
$kernel = $laravel->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
try {
    $kernel->call('migrate', ['--force' => true]); say(trim($kernel->output()));
    $demo = (bool) config('makamin.demo_mode');
    $users = Illuminate\Support\Facades\DB::table('users')->count();
    if ($users === 0) {
        $kernel->call('db:seed', ['--class' => $demo ? 'DemoSeeder' : 'BaselineSeeder', '--force' => true]); say(trim($kernel->output()));
    } else { say("   توجد بيانات سابقة ($users مستخدم): لم تُعد البذور."); }
    $kernel->call('optimize:clear'); $kernel->call('config:cache'); $kernel->call('route:cache');
    say('   ✓');
} catch (Throwable $e) {
    fail('فشل التهيئة: '.get_class($e).': '.$e->getMessage());
}

// 5) تنظيف
@unlink($zip);
say('5) حذف المثبّت والحزمة…');
@unlink(__FILE__);
say('✓ اكتمل التثبيت. افتح الموقع: https://'.($_SERVER['HTTP_HOST'] ?? 'makamin.azzam.cc').'/');
