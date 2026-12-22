<?php

use App\Helpers\Helpers;
use App\Support\Modules;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

afterEach(fn () => Helpers::setTestSettingsOverride(null));

it('is off by default when settings have no modules key', function (): void {
    config(['modules.default_enabled' => false]);
    Helpers::setTestSettingsOverride([]);

    foreach (Modules::KEYS as $key) {
        expect(Modules::enabled($key))->toBeFalse();
    }
});

it('follows the explicit setting over the default', function (): void {
    config(['modules.default_enabled' => false]);
    setModules(['shop' => true]);
    expect(Modules::enabled('shop'))->toBeTrue()
        ->and(Modules::enabled('hr'))->toBeFalse();

    config(['modules.default_enabled' => true]);
    setModules(['shop' => false]);
    expect(Modules::enabled('shop'))->toBeFalse()
        ->and(Modules::enabled('hr'))->toBeTrue();
});

it('casts loose values', function (mixed $value, bool $expected): void {
    config(['modules.default_enabled' => false]);
    setModules(['shop' => $value]);

    expect(Modules::enabled('shop'))->toBe($expected);
})->with([['1', true], ['false', false], [0, false], [true, true], [null, false]]);

it('treats unknown keys as off', function (): void {
    config(['modules.default_enabled' => true]);

    expect(Modules::enabled('foo'))->toBeFalse();
});

it('lists every module state', function (): void {
    config(['modules.default_enabled' => false]);
    setModules(['leads' => true]);

    expect(Modules::all())->toBe([
        'hr' => false, 'shop' => false, 'fitness' => false, 'classes' => false, 'leads' => true,
    ]);
});

it('returns 404 from the module middleware when off and passes when on', function (): void {
    Route::get('/_module-probe', fn () => 'ok')->middleware('module:shop');
    Route::get('/_module-unknown', fn () => 'ok')->middleware('module:foo');

    setModules(['shop' => false]);
    $this->get('/_module-probe')->assertNotFound();

    setModules(['shop' => true]);
    $this->get('/_module-probe')->assertOk();

    $this->get('/_module-unknown')->assertNotFound();
});

it('renders @module blocks only when on', function (): void {
    setModules(['shop' => false]);
    expect(Blade::render("@module('shop') X @endmodule"))->not->toContain('X');

    setModules(['shop' => true]);
    expect(Blade::render("@module('shop') X @endmodule"))->toContain('X');
});
