<?php

use Illuminate\Support\Facades\Blade;

/**
 * WCAG contrast ratio of white text on a brand colour from resources/css/app.css.
 */
function whiteOnBrandContrast(string $shade): float
{
    preg_match("/--color-brand-{$shade}: #([0-9a-f]{6});/i", (string) file_get_contents(resource_path('css/app.css')), $match);

    [$red, $green, $blue] = array_map(function (string $channel): float {
        $value = hexdec($channel) / 255;

        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, str_split($match[1], 2));

    return 1.05 / (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue + 0.05);
}

it('gives white text on primary buttons AA contrast, also on hover', function (): void {
    $html = Blade::render('<x-ui.button>Join</x-ui.button>');

    expect($html)->toMatch('/(?<![:\w-])bg-brand-(\d+) text-white hover:bg-brand-(\d+)/');

    preg_match('/(?<![:\w-])bg-brand-(\d+) text-white hover:bg-brand-(\d+)/', $html, $shades);

    expect(whiteOnBrandContrast($shades[1]))->toBeGreaterThanOrEqual(4.5)
        ->and(whiteOnBrandContrast($shades[2]))->toBeGreaterThanOrEqual(4.5);
});

it('keeps dark text on the lighter orange of member portal buttons', function (): void {
    expect(Blade::render('<x-member.button>Book</x-member.button>'))
        ->toContain('bg-brand-500 text-zinc-950');
});
