<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

it('has a translation for every app key used in the code', function (string $locale): void {
    $files = collect([app_path(), resource_path('views'), base_path('routes')])
        ->flatMap(fn (string $directory): array => File::allFiles($directory))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php');

    $missing = $files
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/(?:__|trans|trans_choice|@lang)\(\s*(['\"])(app\.[A-Za-z0-9_.\-]+)\\1\s*[,)]/", $file->getContents(), $matches);

            return $matches[2];
        })
        ->unique()
        ->reject(fn (string $key): bool => Lang::has($key, $locale, false))
        ->values()
        ->all();

    expect($missing)->toBe([]);
})->with(['en', 'ro']);
