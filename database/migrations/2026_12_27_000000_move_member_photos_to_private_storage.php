<?php

use App\Contracts\SettingsRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

        $paths = DB::table('members')->whereNotNull('photo')->distinct()->pluck('photo');

        foreach ($paths as $path) {
            $path = (string) $path;

            if ($path === '' || ! $source->exists($path)) {
                continue;
            }

            if (! $target->writeStream($path, $source->readStream($path))) {
                throw new RuntimeException("Could not copy member photo: {$path}");
            }

            // A staff photo or the gym logo may share the file name: that copy stays public.
            if ($from !== 'public' || ! in_array($path, $stillPublic, true)) {
                $source->delete($path);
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
