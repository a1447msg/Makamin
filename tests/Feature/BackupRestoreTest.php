<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\User;
use App\Services\BackupService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class BackupRestoreTest extends TestCase
{
    use DatabaseMigrations;

    public function test_backup_restores_into_a_fresh_database_and_contains_no_secrets(): void
    {
        $this->seed(DemoSeeder::class);
        $before = ['users' => User::count(), 'attempts' => Attempt::count(), 'certs' => Certificate::count(), 'regs' => DB::table('registrations')->count()];
        $codeBefore = Certificate::first()->code;
        $dir = sys_get_temp_dir().'/mk-backup-'.uniqid();
        $path = app(BackupService::class)->create($dir);
        $this->assertFileExists($path);

        // لا أسرار: لا .env، ولا مفتاح التطبيق، ولا كلمات مرور خام
        $zip = new ZipArchive();
        $zip->open($path);
        $blob = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $this->assertStringNotContainsString('.env', $name);
            $blob .= $zip->getFromIndex($i);
        }
        $zip->close();
        $this->assertStringNotContainsString(config('app.key'), $blob);
        $this->assertStringNotContainsString('DB_PASSWORD', $blob);
        $this->assertStringNotContainsString(env('MAKAMIN_DEMO_PASSWORD', 'zzz-none'), $blob);

        // استعادة إلى قاعدة جديدة
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->assertSame(0, User::count());
        $counts = app(BackupService::class)->restore($path, false);
        $this->assertSame($before['users'], User::count());
        $this->assertSame($before['attempts'], Attempt::count());
        $this->assertSame($before['certs'], Certificate::count());
        $this->assertSame($before['regs'], DB::table('registrations')->count());
        $this->assertSame($codeBefore, Certificate::first()->code);
        $this->assertSame($before['users'], $counts['users']);
        // النتيجة المحفوظة سليمة بعد الاستعادة
        $this->assertEqualsWithDelta(4.67, Attempt::first()->result['means']['org'], 0.01);
    }
}
