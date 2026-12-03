<?php

namespace App\Console\Commands;

use App\Helpers\Helpers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use ZipArchive;

#[Description('Create a zip backup of the database and settings to the configured folder')]
#[Signature('app:backup {--trigger= : Trigger type: manual, after_member, end_of_day, pre-restore} {--force : Run even when backup is disabled}')]
class BackupApplication extends Command
{
    public function handle(): int
    {
        $settings = Helpers::getSettings();
        $backup = is_array($settings['backup'] ?? null) ? $settings['backup'] : [];

        $isForced = (bool) $this->option('force');

        if (! $isForced && empty($backup['enabled'])) {
            $this->info('Backup is disabled.');

            return self::SUCCESS;
        }

        $path = trim((string) ($backup['path'] ?? ''));

        if ($path === '') {
            $this->error('Backup path is not configured.');

            return self::FAILURE;
        }

        $path = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);

        if (! is_dir($path) && ! mkdir($path, 0755, true)) {
            $this->error("Cannot create backup directory: {$path}");

            return self::FAILURE;
        }

        $filename = 'julius-gym-backup-'.now()->format('Y-m-d_H-i-s').'.zip';
        $zipPath = $path.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Cannot create ZIP archive: {$zipPath}");

            return self::FAILURE;
        }

        $dumpPath = null;
        $dbPath = database_path('database.sqlite');

        if (DB::connection()->getDriverName() === 'pgsql') {
            $dumpPath = $zipPath.'.sql';
            $error = $this->dumpPostgres($dumpPath);

            if ($error !== null) {
                @unlink($dumpPath);
                $this->error("PostgreSQL dump failed, no backup created: {$error}");

                return self::FAILURE;
            }

            $zip->addFile($dumpPath, 'database.sql');
        } elseif (file_exists($dbPath)) {
            $zip->addFile($dbPath, 'database.sqlite');
        }

        $settingsPath = storage_path('data/settingsData.json');
        if (file_exists($settingsPath)) {
            $zip->addFile($settingsPath, 'settingsData.json');
        }

        $zip->close();

        if ($dumpPath !== null) {
            @unlink($dumpPath);
        }

        $keep = max(1, (int) ($backup['keep_backups'] ?? 7));
        $this->rotateBackups($path, $keep);

        $this->info("Backup created: {$zipPath}");

        return self::SUCCESS;
    }

    /**
     * Write a plain SQL dump of the PostgreSQL database; restore it with psql.
     *
     * @return string|null The error output, or null on success.
     */
    private function dumpPostgres(string $target): ?string
    {
        $config = DB::connection()->getConfig();

        $result = Process::timeout(600)
            ->env(['PGPASSWORD' => (string) ($config['password'] ?? '')])
            ->run([
                'pg_dump',
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-privileges',
                '--host='.Arr::first(Arr::wrap($config['host'] ?? '127.0.0.1')),
                '--port='.($config['port'] ?? 5432),
                '--username='.($config['username'] ?? ''),
                '--file='.$target,
                (string) $config['database'],
            ]);

        return $result->successful() ? null : trim($result->errorOutput());
    }

    private function rotateBackups(string $path, int $keep): void
    {
        $files = glob($path.DIRECTORY_SEPARATOR.'julius-gym-backup-*.zip');

        if ($files === false || count($files) <= $keep) {
            return;
        }

        sort($files);

        foreach (array_slice($files, 0, count($files) - $keep) as $old) {
            @unlink($old);
        }
    }
}
