<?php

use App\Contracts\SettingsRepository;

function homeStructuredData(): array
{
    $html = (string) test()->get('/')->assertOk()->getContent();
    preg_match('~<script type="application/ld\+json">(.+?)</script>~s', $html, $match);

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

it('names the town in the title, the description and the page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Julius Fitness Gym – sală de fitness în Jibou</title>', false)
        ->assertSee('<meta name="description" content="Sală de fitness în Jibou', false)
        ->assertSee('Str. Wesselényi Miklós nr. 2, Jibou, Sălaj')
        ->assertSee('https://www.google.com/maps/search/', false);
});

it('describes the gym to search engines', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->put(array_replace_recursive($settings->get(), [
        'general' => ['gym_contact' => '0700 000 001 / 0700 000 002', 'gym_email' => 'sala@example.com'],
    ]));

    $gym = homeStructuredData();

    expect($gym['@type'])->toBe('ExerciseGym')
        ->and($gym['address']['addressLocality'])->toBe('Jibou')
        ->and($gym['telephone'])->toBe('0700 000 001')
        ->and($gym['email'])->toBe('sala@example.com');
});

it('tells search engines the same hours as the page', function (): void {
    $rows = trans('public.schedule.rows', [], 'ro');

    foreach (homeStructuredData()['openingHoursSpecification'] as $index => $hours) {
        expect("{$hours['opens']} – {$hours['closes']}")->toBe($rows[$index]['hours']);
    }
});

it('gives shared links a preview', function (string $path): void {
    $this->get($path)
        ->assertOk()
        ->assertSee('rel="canonical"', false)
        ->assertSee('property="og:image"', false);
})->with(['/', '/confidentialitate']);

it('has a preview picture of the announced size', function (): void {
    expect(array_slice(getimagesize(public_path('images/app/share.png')), 0, 2))->toBe([1200, 630]);
});

it('lists the public pages in the sitemap', function (): void {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and(simplexml_load_string((string) $response->getContent())->url)->toHaveCount(2);
});
