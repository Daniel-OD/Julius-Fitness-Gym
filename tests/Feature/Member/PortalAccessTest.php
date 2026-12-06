<?php

use App\Models\Member;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

function portalMember(bool $verified = true): Member
{
    $member = Member::factory()->create(['email' => fake()->unique()->safeEmail()]);
    $member->forceFill([
        'password' => Hash::make('secret-password'),
        'email_verified_at' => $verified ? now() : null,
    ])->save();

    return $member;
}

dataset('protected member pages', ['member.dashboard', 'member.qr.show', 'member.qr.download', 'member.password.edit', 'member.plans']);

it('sends guests to the member login', function (string $route): void {
    get(route($route))->assertRedirect('/member/login');
})->with('protected member pages');

it('sends unverified members to the verification page', function (string $route): void {
    actingAs(portalMember(verified: false), 'member')
        ->get(route($route))
        ->assertRedirect(route('member.verify-email'));
})->with('protected member pages');

it('returns the member to the page they asked for after logging in', function (): void {
    $member = portalMember();

    get(route('member.qr.show'))->assertRedirect('/member/login');

    post(route('member.login'), ['email' => $member->email, 'password' => 'secret-password'])
        ->assertRedirect(route('member.qr.show'));

    assertAuthenticatedAs($member, 'member');
});

it('locks the login after five failed attempts, even for the right password', function (): void {
    $member = portalMember();

    foreach (range(1, 5) as $attempt) {
        post(route('member.login'), ['email' => $member->email, 'password' => 'wrong-password']);
    }

    post(route('member.login'), ['email' => $member->email, 'password' => 'secret-password'])
        ->assertSessionHasErrors('email');

    assertGuest('member');
});

it('logs the member out', function (): void {
    actingAs(portalMember(), 'member')
        ->post(route('member.logout'))
        ->assertRedirect('/member/login');

    assertGuest('member');
});

it('does not give a member access to the staff panels', function (string $url): void {
    $response = actingAs(portalMember(), 'member')->get($url);

    expect($response->status())->not->toBe(200);
})->with(['/admin/dashboard', '/admin/members', '/admin/settings', '/office', '/reception/scan']);

it('does not treat a staff session as a member session', function (): void {
    actingAs(adminPanelUser(), 'web');

    get(route('member.dashboard'))->assertRedirect('/member/login');
});
