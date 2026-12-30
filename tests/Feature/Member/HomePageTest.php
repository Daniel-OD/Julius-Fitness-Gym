<?php

use App\Models\Member;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('invites a visitor to subscribe', function (): void {
    get(route('home'))
        ->assertOk()
        ->assertSee(__('public.hero.cta_start'))
        ->assertSee(__('public.start.title'))
        ->assertDontSee(__('public.hero.cta_qr'))
        ->assertDontSee(__('public.nav.portal'));
});

it('offers the QR code and the account to a member with a subscription', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);
    Subscription::factory()->for($member)->create();

    actingAs($member, 'member')
        ->get(route('home'))
        ->assertOk()
        ->assertSee(route('member.qr.show'))
        ->assertSee(route('member.dashboard'))
        ->assertSee(__('public.cta.member_title'))
        ->assertDontSee(__('public.hero.cta_start'))
        ->assertDontSee(__('public.plans.cta_now'))
        ->assertDontSee(__('public.start.title'));
});

it('asks a member without a subscription to choose one', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);

    actingAs($member, 'member')
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('public.hero.cta_choose'))
        ->assertSee(route('member.plans'))
        ->assertDontSee(route('member.qr.show'));
});

it('sends a member with an unconfirmed email to the account, not to the QR code', function (): void {
    $member = Member::factory()->create(['email_verified_at' => null]);
    Subscription::factory()->for($member)->create();

    actingAs($member, 'member')
        ->get(route('home'))
        ->assertOk()
        ->assertSee(route('member.dashboard'))
        ->assertDontSee(route('member.qr.show'))
        ->assertDontSee(__('public.hero.cta_start'));
});

it('shows the full gym name in the header of public and sign-in pages', function (string $route): void {
    get(route($route))
        ->assertOk()
        ->assertSee('Julius Fitness Gym')
        ->assertDontSee('>Julius Fitness<', false);
})->with(['home', 'member.login', 'member.password.request']);

it('offers the light and dark switch on the home page and in the member account', function (): void {
    get(route('home'))->assertOk()->assertSee(__('app.ui.toggle_theme'));

    $member = Member::factory()->create(['email_verified_at' => now()]);
    Subscription::factory()->for($member)->create();

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertOk()
        ->assertSee(__('app.ui.toggle_theme'));
});
