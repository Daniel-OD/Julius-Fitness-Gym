<?php

use App\Console\Commands\RestoreApplication;
use Illuminate\Support\Facades\File;

/**
 * app:restore copies the extracted database.sqlite over the real on-disk
 * database file (a hardcoded database_path(), not the sqlite :memory: test
 * connection) — so only the zip-slip rejection path is exercised here. It
 * fails before any extraction or file copy happens, which is what makes it
 * safe to run against the real project database during a test run.
 */
function buildZip(string $path, array $entries): void
{
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($entries as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();
}

beforeEach(function (): void {
    if (config('database.default') !== 'sqlite') {
        $this->markTestSkipped('app:restore only supports SQLite.');
    }
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('app/testing-zips'));
});

it('rejects a backup zip containing a path-traversal entry', function (): void {
    $dir = storage_path('app/testing-zips');
    File::ensureDirectoryExists($dir);
    $zipPath = $dir.'/malicious.zip';

    buildZip($zipPath, [
        'database.sqlite' => "SQLite format 3\0".str_repeat("\0", 100),
        '../../etc/evil.txt' => 'payload',
    ]);

    $this->artisan('app:restore', ['zip' => $zipPath, '--skip-pre-backup' => true])
        ->expectsOutputToContain('unsafe path')
        ->assertFailed();
});

it('rejects a backup zip with a windows-style traversal entry', function (): void {
    $dir = storage_path('app/testing-zips');
    File::ensureDirectoryExists($dir);
    $zipPath = $dir.'/malicious-win.zip';

    buildZip($zipPath, [
        'database.sqlite' => "SQLite format 3\0".str_repeat("\0", 100),
        '..\\..\\evil.txt' => 'payload',
    ]);

    $this->artisan('app:restore', ['zip' => $zipPath, '--skip-pre-backup' => true])
        ->expectsOutputToContain('unsafe path')
        ->assertFailed();
});

it('accepts a backup zip whose entries are all safe, relative paths', function (): void {
    $dir = storage_path('app/testing-zips');
    File::ensureDirectoryExists($dir);
    $zipPath = $dir.'/safe.zip';

    buildZip($zipPath, [
        'database.sqlite' => "SQLite format 3\0".str_repeat("\0", 100),
        'settingsData.json' => '{}',
    ]);

    $zip = new ZipArchive;
    $zip->open($zipPath);

    expect((new ReflectionClass(RestoreApplication::class))
        ->getMethod('hasSafeEntryNames')
        ->invoke(new RestoreApplication, $zip))
        ->toBeTrue();

    $zip->close();
});
