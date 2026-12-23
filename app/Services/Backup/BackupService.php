<?php

namespace App\Services\Backup;

use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Builds the one-file backup the dashboard button downloads: the database, the
 * uploaded files and a manifest, zipped together.
 *
 * The automatic backup on the database provider only covers the database rows.
 * This archive is the copy that also holds the images and logos, and that the
 * site owner keeps on his own machine.
 */
class BackupService
{
    public const TMP_DIR = 'app/backup-tmp';

    /**
     * @return array{path: string, filename: string, bytes: int, tables: int, rows: int, files: int}
     */
    public function build(?string $createdBy = null): array
    {
        @set_time_limit(0);

        $workDir = storage_path(self::TMP_DIR);
        File::ensureDirectoryExists($workDir, 0775, true);
        $this->prune($workDir);

        $stamp = now()->format('Y-m-d_His');
        $filename = "demora-backup-{$stamp}.zip";
        $zipPath = $workDir.DIRECTORY_SEPARATOR.$filename;
        $dumpPath = $workDir.DIRECTORY_SEPARATOR."demora-{$stamp}.sql";

        try {
            $database = (new DatabaseDumper())->dump(DB::connection()->getPdo(), $dumpPath);
            $uploads = $this->collectUploads();

            $manifest = [
                'application' => 'DEMORA quotation system',
                'created_at' => now()->toIso8601String(),
                'created_by' => $createdBy,
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
                'database' => $database,
                'uploads' => [
                    'count' => count($uploads),
                    'bytes' => (int) array_sum(array_column($uploads, 'bytes')),
                ],
                'contents' => ['database.sql', 'files/', 'manifest.json', 'README-restore.txt'],
            ];

            $zip = new ZipWriter($zipPath);
            $zip->addFile('database.sql', $dumpPath);
            $zip->addString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            $zip->addString('README-restore.txt', $this->readme($manifest));

            foreach ($uploads as $upload) {
                $zip->addFile($upload['name'], $upload['path']);
            }

            $zip->finish();
        } finally {
            if (is_file($dumpPath)) {
                @unlink($dumpPath);
            }
        }

        clearstatcache(true, $zipPath);

        if (! is_file($zipPath)) {
            throw new \RuntimeException('The backup archive was not written.');
        }

        return [
            'path' => $zipPath,
            'filename' => $filename,
            'bytes' => (int) filesize($zipPath),
            'tables' => (int) $database['tables'],
            'rows' => (int) $database['rows'],
            'files' => count($uploads),
        ];
    }

    /**
     * What the next backup would carry, for the settings page.
     *
     * @return array{driver: string, database: string, tables: int, rows: int, files: int, bytes: int}
     */
    public function summary(): array
    {
        $pdo = DB::connection()->getPdo();
        $dumper = new DatabaseDumper();
        $tables = $dumper->tableNames($pdo);
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $rows = 0;

        if ($tables !== []) {
            // One round trip for every count: a query per table is slow against a
            // hosted database.
            $selects = [];

            foreach ($tables as $index => $table) {
                $quoted = '"'.str_replace('"', '""', $table).'"';
                $selects[] = "(select count(*) from {$quoted}) as c{$index}";
            }

            $row = $pdo->query('select '.implode(' + ', $selects).' as total')->fetch(\PDO::FETCH_ASSOC);
            $rows = (int) ($row['total'] ?? 0);
        }

        $uploads = $this->collectUploads();

        return [
            'driver' => $driver,
            'database' => $dumper->databaseName($pdo, $driver),
            'tables' => count($tables),
            'rows' => $rows,
            'files' => count($uploads),
            'bytes' => (int) array_sum(array_column($uploads, 'bytes')),
        ];
    }

    /**
     * Every uploaded file: product and category images, company logos, the
     * branding logo. The public disk is what the site serves; the private disk
     * is included too in case anything lands there later.
     *
     * @return array<int, array{name: string, path: string, bytes: int}>
     */
    private function collectUploads(): array
    {
        $roots = [
            'public' => storage_path('app/public'),
            'private' => storage_path('app/private'),
        ];

        $files = [];

        foreach ($roots as $label => $root) {
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

                $files[] = [
                    'name' => "files/{$label}/{$relative}",
                    'path' => $file->getPathname(),
                    'bytes' => (int) $file->getSize(),
                ];
            }
        }

        usort($files, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $files;
    }

    /**
     * A download that is interrupted would otherwise leave a half-written file
     * on the host; anything older than a day is removed on the next run.
     */
    private function prune(string $workDir): void
    {
        try {
            foreach (File::files($workDir) as $file) {
                if ($file->getMTime() < now()->subDay()->getTimestamp()) {
                    @unlink($file->getPathname());
                }
            }
        } catch (Throwable) {
            // A leftover temp file is not worth failing the backup over.
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function readme(array $manifest): string
    {
        $created = $manifest['created_at'] ?? '';
        $tables = $manifest['database']['tables'] ?? 0;
        $rows = $manifest['database']['rows'] ?? 0;
        $files = $manifest['uploads']['count'] ?? 0;

        return <<<TXT
        نسخة احتياطية - نظام عروض أسعار ديمورا
        DEMORA quotation system - backup
        ================================================

        التاريخ / Created: {$created}
        قاعدة البيانات / Database: {$tables} جدول، {$rows} صف
        الملفات المرفوعة / Uploaded files: {$files} ملف

        محتويات الملف / What is inside
        ------------------------------------------------
        database.sql      كل بيانات قاعدة البيانات (شركات، منتجات، عروض، إعدادات)
        files/public/     الصور والشعارات المرفوعة من الموقع
        manifest.json     تفاصيل النسخة (التاريخ، عدد الصفوف، عدد الملفات)
        README-restore.txt هذا الملف

        طريقة الاستعادة / How to restore
        ------------------------------------------------
        1. أنشئ قاعدة بيانات فارغة (Postgres أو Neon) وحط رابطها في DB_URL في ملف .env
           Create an empty Postgres database and point DB_URL at it.
        2. نزّل نفس إصدار الكود من GitHub ثم:
           php artisan migrate --force
        3. حمّل البيانات:
           psql "\$DB_URL" -f database.sql
        4. انسخ محتويات files/public إلى storage/app/public ثم:
           php artisan storage:link

        ملاحظة: ملف .env (فيه كلمات المرور) غير موجود داخل النسخة عن قصد.
        Note: .env is deliberately left out, it holds the passwords.
        TXT;
    }
}
