<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

/**
 * نسخ احتياطي محمول (NDJSON لكل جدول داخل zip) + استعادة إلى قاعدة فارغة.
 * لا يتضمن .env ولا مفاتيح التطبيق. جداول الجلسات والكاش تُستثنى. الملفات الخاصة تُضم من storage/app/private.
 */
class BackupService
{
    private const SKIP = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'migrations'];

    public function create(string $dir): string
    {
        @mkdir($dir, 0700, true);
        $path = rtrim($dir, '/').'/makamin-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $manifest = ['created_at' => now()->toIso8601String(), 'tables' => []];
        foreach ($this->tables() as $t) {
            $lines = [];
            DB::table($t)->orderBy(Schema::hasColumn($t, 'id') ? 'id' : (Schema::getColumnListing($t)[0]))->chunk(500, function ($rows) use (&$lines) {
                foreach ($rows as $r) {
                    $lines[] = json_encode((array) $r, JSON_UNESCAPED_UNICODE);
                }
            });
            $zip->addFromString("tables/{$t}.ndjson", implode("\n", $lines));
            $manifest['tables'][$t] = count($lines);
        }
        $priv = storage_path('app/private');
        if (is_dir($priv)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($priv, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && ! str_contains($f->getPathname(), '/backups/')) {
                    $zip->addFile($f->getPathname(), 'files/'.ltrim(str_replace($priv, '', $f->getPathname()), '/'));
                }
            }
        }
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->close();
        @chmod($path, 0600);

        return $path;
    }

    /** يستعيد إلى الاتصال الحالي (يجب أن تكون المهاجرات منفذة والجداول فارغة). يعيد عدد الصفوف لكل جدول. */
    public function restore(string $zipPath, bool $withFiles = true): array
    {
        $zip = new ZipArchive();
        throw_unless($zip->open($zipPath) === true, new \RuntimeException('ملف النسخة غير صالح.'));
        $counts = [];
        $order = $this->tables();
        Schema::disableForeignKeyConstraints(); // يجب خارج المعاملة (PRAGMA في SQLite لا يعمل داخلها)
        DB::transaction(function () use ($zip, $order, &$counts) {
            foreach ($order as $t) {
                $raw = $zip->getFromName("tables/{$t}.ndjson");
                if ($raw === false || trim($raw) === '') {
                    $counts[$t] = 0;
                    continue;
                }
                $rows = array_map(fn ($l) => json_decode($l, true), explode("\n", trim($raw)));
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($t)->insert($chunk);
                }
                $counts[$t] = count($rows);
            }
        });
        Schema::enableForeignKeyConstraints();
        if ($withFiles) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (str_starts_with($n, 'files/') && ! str_ends_with($n, '/')) {
                    $dest = storage_path('app/private/'.substr($n, 6));
                    @mkdir(dirname($dest), 0700, true);
                    file_put_contents($dest, $zip->getFromIndex($i));
                }
            }
        }
        $zip->close();

        return $counts;
    }

    /** @return string[] */
    private function tables(): array
    {
        $all = array_map(fn ($t) => $t['name'], Schema::getTables());

        return array_values(array_filter($all, fn ($t) => ! in_array($t, self::SKIP, true) && ! str_starts_with($t, 'sqlite_')));
    }
}
