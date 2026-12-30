<?php

use App\Models\Member;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('closes sign-up and the privacy page on the live site', function (string $url): void {
    config(['app.url' => $url]);

    get(route('member.register'))->assertRedirect(route('member.login'));
    post(route('member.register'), [
        'name' => 'Test Fictiv',
        'email' => 'test.fictiv@example.com',
        'contact' => '0700000000',
        'password' => 'parola-de-test-123',
        'password_confirmation' => 'parola-de-test-123',
    ])->assertNotFound();
    get(route('privacy'))->assertRedirect(route('member.login'));

    foreach (['home', 'member.login'] as $page) {
        get(route($page))->assertOk()
            ->assertDontSee('/confidentialitate')
            ->assertDontSee('/member/register');
    }

    expect(Member::query()->count())->toBe(0);
})->with(['https://juliusgym.ro', 'https://www.juliusgym.ro']);

it('keeps them open elsewhere', function (): void {
    config(['app.url' => 'https://beta.juliusgym.ro']);

    get(route('member.register'))->assertOk()->assertSee('/member/register');
    get(route('privacy'))->assertOk();
});

it('follows the override when one is set', function (): void {
    config(['app.url' => 'https://juliusgym.ro', 'app.public_signup' => true]);

    get(route('member.register'))->assertOk();

    config(['app.url' => 'https://beta.juliusgym.ro', 'app.public_signup' => false]);

    get(route('privacy'))->assertRedirect(route('member.login'));
});
