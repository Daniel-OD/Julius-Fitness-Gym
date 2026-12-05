<?php

use Illuminate\Support\Facades\File;

it('keeps its own livewire handle in the import button, which is removed once the import starts', function (): void {
    $view = File::get(resource_path('views/components/filament/⚡member-import-wizard.blade.php'));

    expect($view)
        ->toContain('const wire = $wire;')
        ->toContain('wire.importChunk(offset)')
        ->not->toContain('$wire.importChunk(');
});
