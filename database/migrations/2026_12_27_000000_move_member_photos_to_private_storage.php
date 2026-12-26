<?php

use App\Contracts\SettingsRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Member photos used to live on the public disk, readable by anyone with the URL.
 * Paths stay the same, only the disk changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->move('public', 'member_photos');
    }

    public function down(): void
    {
        $this->move('member_photos', 'public');
    }

    private function move(string $from, string $to): void
    {
        $source = Storage::disk($from);
        $target = Storage::disk($to);
        $stillPublic = $this->pathsUsedElsewhere();

        $paths = DB::table('members')->whereNotNull('photo')->distinct()->pluck('photo')
            ->map(fn (mixed $path): string => (string) $path)
            ->filter(fn (string $path): bool => $path !== '' && $source->exists($path))
            ->values();

        foreach ($paths as $path) {
            $this->prepareDirectory($source->path(dirname($path)), $target->path(''), $target->path(dirname($path)));
        }

        foreach ($paths as $path) {
            if (! $target->writeStream($path, $source->readStream($path))) {
                throw new RuntimeException("Could not copy member photo: {$path}");
            }

            @chmod($target->path($path), 0664);

            // A staff photo or the gym logo may share the file name: that copy stays public.
            if ($from !== 'public' || ! in_array($path, $stillPublic, true)) {
                if (! $source->delete($path)) {
                    throw new RuntimeException("Could not remove the public copy of: {$path}");
                }
            }
        }

        if ($paths->isNotEmpty()) {
            (new ConsoleOutput)->writeln("Member photos moved from {$from} to {$to}: {$paths->count()}");
        }
    }

    /**
     * The migration may run as a different user than the web server, so the new
     * folders take the group of the old ones and stay writable by that group.
     * Fails before anything is moved if the web server could end up locked out.
     */
    private function prepareDirectory(string $sourceDirectory, string $targetRoot, string $targetDirectory): void
    {
        if (! is_writable($sourceDirectory)) {
            throw new RuntimeException("No permission to move photos out of: {$sourceDirectory}");
        }

        if (! is_dir($targetDirectory) && ! mkdir($targetDirectory, 0775, true) && ! is_dir($targetDirectory)) {
            throw new RuntimeException("Could not create: {$targetDirectory}");
        }

        foreach (array_unique([rtrim($targetRoot, '/'), rtrim($targetDirectory, '/.')]) as $directory) {
            clearstatcache();

            $shared = @chgrp($directory, (int) filegroup($sourceDirectory)) && @chmod($directory, 02775);
            $sameOwner = fileowner($directory) === fileowner($sourceDirectory);

            if (! $shared && ! $sameOwner) {
                throw new RuntimeException("Could not give the web server access to: {$directory}");
            }
        }
    }

    /**
     * @return list<string>
     */
    private function pathsUsedElsewhere(): array
    {
        $logo = data_get(app(SettingsRepository::class)->get(), 'general.gym_logo');

        return DB::table('users')->whereNotNull('photo')->pluck('photo')
            ->push(is_array($logo) ? reset($logo) : $logo)
            ->filter()
            ->map(fn (mixed $path): string => (string) $path)
            ->values()
            ->all();
    }
};
