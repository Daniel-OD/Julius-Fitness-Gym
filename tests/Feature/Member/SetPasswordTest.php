<?php

use App\Jobs\SendMemberPortalInvitation;
use App\Models\Member;
use App\Services\Members\MemberPasswordSetupLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

function passwordlessMember(): Member
{
    return Member::factory()->create(['email' => 'new@example.com', 'password' => null]);
}

/**
 * @return array<string, string>
 */
function newPasswordPayload(): array
{
    return ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
}

it('does not let anyone set a password knowing only the email', function (): void {
    Queue::fake();
    $member = passwordlessMember();

    post(route('member.set-password.send'), ['email' => $member->email, ...newPasswordPayload()]);
    post('/member/set-password/'.$member->id, newPasswordPayload())->assertForbidden();

    expect($member->fresh()->password)->toBeNull();
    assertGuest('member');
});

it('emails a setup link to a passwordless member', function (): void {
    Queue::fake();
    $member = passwordlessMember();

    post(route('member.set-password.send'), ['email' => $member->email])->assertSessionHas('status');

    Queue::assertPushed(SendMemberPortalInvitation::class, fn ($job): bool => $job->memberId === $member->id);
});

it('answers the same way and sends nothing for unknown or already protected accounts', function (string $email): void {
    Queue::fake();
    Member::factory()->create(['email' => 'has@example.com', 'password' => 'secret-password']);

    post(route('member.set-password.send'), ['email' => $email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    Queue::assertNothingPushed();
})->with(['has@example.com', 'nobody@example.com']);

it('limits how many setup emails one member can receive', function (): void {
    Queue::fake();
    $member = passwordlessMember();

    foreach (range(1, 5) as $attempt) {
        post(route('member.set-password.send'), ['email' => $member->email]);
    }

    Queue::assertPushed(SendMemberPortalInvitation::class, 3);
});

it('sets the password through the signed link only once', function (): void {
    $member = passwordlessMember();
    $url = app(MemberPasswordSetupLink::class)->for($member);

    get($url)->assertOk()->assertSee('name="password"', false);
    post($url, newPasswordPayload())->assertRedirect('/member/dashboard');

    assertAuthenticatedAs($member, 'member');

    auth('member')->logout();
    post($url, ['password' => 'other-password-1', 'password_confirmation' => 'other-password-1'])->assertForbidden();
});

it('rejects an expired link and a link for a previous email', function (): void {
    $member = passwordlessMember();
    $url = app(MemberPasswordSetupLink::class)->for($member);

    $member->update(['email' => 'changed@example.com']);
    post($url, newPasswordPayload())->assertForbidden();

    $url = app(MemberPasswordSetupLink::class)->for($member->fresh());
    $this->travel(8)->days();
    post($url, newPasswordPayload())->assertForbidden();

    expect($member->fresh()->password)->toBeNull();
});
