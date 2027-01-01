<?php

use App\Models\Member;
use App\Models\User;
use App\Services\Members\MemberPasswordSetupLink;
use Database\Seeders\ClientRoleSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

function registrationWithoutConsent(): array
{
    return [
        'name' => 'Test Fictiv',
        'email' => 'test.fictiv@example.com',
        'contact' => '0700000000',
        'password' => 'parola-de-test-123',
        'password_confirmation' => 'parola-de-test-123',
    ];
}

it('creates no account online without the privacy tick', function (): void {
    get(route('member.register'))->assertOk()->assertSee('name="privacy"', false);

    post(route('member.register'), registrationWithoutConsent())->assertSessionHasErrors('privacy');

    expect(Member::query()->count())->toBe(0);
});

it('keeps the date of the agreement given at sign-up', function (): void {
    post(route('member.register'), [...registrationWithoutConsent(), 'privacy' => '1'])
        ->assertRedirect(route('member.verify-email'));

    expect(Member::query()->sole()->privacy_accepted_at)->not->toBeNull();
});

it('asks a member added at reception to agree at the first login', function (): void {
    $member = Member::factory()->create([
        'email' => 'receptie@example.com', 'password' => null, 'email_verified_at' => null, 'privacy_accepted_at' => null,
    ]);

    post(app(MemberPasswordSetupLink::class)->for($member), [
        'password' => 'parola-de-test-123',
        'password_confirmation' => 'parola-de-test-123',
    ])->assertRedirect('/member/dashboard');

    get(route('member.privacy-consent'))->assertOk()->assertSee(__('app.member_data.consent_title'));

    foreach (['member.dashboard', 'member.qr.show', 'member.plans', 'member.password.edit'] as $page) {
        get(route($page))->assertRedirect(route('member.privacy-consent'));
    }

    post(route('member.privacy-consent.store'))->assertSessionHasErrors('privacy');
    expect($member->fresh()->privacy_accepted_at)->toBeNull();

    post(route('member.privacy-consent.store'), ['privacy' => '1'])->assertRedirect();
    expect($member->fresh()->privacy_accepted_at)->not->toBeNull();

    get(route('member.password.edit'))->assertOk();
});

it('leaves the privacy rights and logout open before the agreement', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now(), 'privacy_accepted_at' => null]);

    actingAs($member, 'member')->get(route('member.data'))->assertOk();
    get(route('member.data.download'))->assertOk();
    getJson(route('member.qr.live'))->assertForbidden();
    post(route('member.logout'))->assertRedirect();
});

it('asks for the agreement in the client portal too', function (): void {
    (new ClientRoleSeeder)->run();
    $user = User::factory()->create();
    $user->assignRole('client');
    $member = Member::factory()->create(['privacy_accepted_at' => null]);
    $member->user()->associate($user)->save();

    actingAs($user)->get(route('client.dashboard'))->assertRedirect(route('client.privacy-consent'));
    get(route('client.privacy-consent'))->assertOk()->assertSee('name="privacy"', false);
    post(route('client.privacy-consent.store'), ['privacy' => '1'])->assertRedirect(route('client.dashboard'));
    get(route('client.dashboard'))->assertOk();
});
