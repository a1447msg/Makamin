<?php

use App\Services\AutomationEngine;
use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('makamin:tick', function (AutomationEngine $a) {
    $r = $a->tick();
    $this->info('executed: '.$r['executed']);
})->purpose('تشغيل مهام الأتمتة المؤجلة والتذكيرات');

Artisan::command('makamin:backup {--dir=}', function (BackupService $b) {
    $p = $b->create($this->option('dir') ?: storage_path('app/backups'));
    $this->info($p);
})->purpose('نسخة احتياطية محمولة للقاعدة والملفات الخاصة');

Artisan::command('makamin:restore {file} {--no-files}', function (BackupService $b) {
    $counts = $b->restore($this->argument('file'), ! $this->option('no-files'));
    $this->table(['table', 'rows'], collect($counts)->map(fn ($c, $t) => [$t, $c])->values()->all());
})->purpose('استعادة نسخة احتياطية إلى قاعدة فارغة منفذ عليها المهاجرات');

Schedule::command('makamin:tick')->everyFiveMinutes();
Schedule::command('makamin:backup')->dailyAt('02:30');
Schedule::command('queue:work --stop-when-empty --tries=1')->everyMinute();
