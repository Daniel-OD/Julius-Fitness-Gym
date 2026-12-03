<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

it('defines every literal translation key in each admin locale', function (string $locale): void {
    $missing = collect([app_path(), resource_path('views'), base_path('routes')])
        ->flatMap(fn (string $directory) => File::allFiles($directory))
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all('/(?:__|@lang|trans|trans_choice)\(\s*([\'"])((?:app|public)\.[A-Za-z0-9_.\-]+(?<!\.))\1\s*[\),]/', (string) file_get_contents($file->getPathname()), $matches);

            return $matches[2];
        })
        ->unique()
        ->reject(fn (string $key): bool => Lang::hasForLocale($key, $locale))
        ->values()
        ->all();

    expect($missing)->toBe([]);
})->with(['en', 'ro']);
