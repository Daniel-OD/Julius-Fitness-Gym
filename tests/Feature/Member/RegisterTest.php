<?php

use App\Models\Member;
use App\Notifications\Member\MemberVerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

it('shows the register page', function (): void {
    get(route('member.register'))
        ->assertOk()
        ->assertViewIs('member.auth.index')
        ->assertViewHas('mode', 'register');
});

it('registers a new member with valid data', function (): void {
    post(route('member.register'), [
        'name' => 'Test Member',
        'email' => 'test@example.com',
        'contact' => '0712345678',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertRedirect(route('member.verify-email'));

    assertDatabaseHas('members', ['email' => 'test@example.com']);
    assertAuthenticatedAs(Member::where('email', 'test@example.com')->first(), 'member');
});

it('shows the phone number label on the register page', function (): void {
    get(route('member.register'))
        ->assertOk()
        ->assertSee(__('app.member.auth.contact_label'));
});

it('flashes a status message after registration that is displayed on the verify-email page', function (): void {
    post(route('member.register'), [
        'name' => 'Test Member',
        'email' => 'test@example.com',
        'contact' => '0712345678',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertSessionHas('status', __('app.member.auth.verify_before_continue'));

    get(route('member.verify-email'))
        ->assertOk()
        ->assertSee(__('app.member.auth.verify_before_continue'));
});

it('rejects duplicate email on registration', function (): void {
    Member::factory()->create(['email' => 'existing@example.com']);

    post(route('member.register'), [
        'name' => 'Another',
        'email' => 'existing@example.com',
        'contact' => '0712345678',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertSessionHasErrors('email');
});

it('sends verification email after registration', function (): void {
    Notification::fake();

    post(route('member.register'), [
        'name' => 'Test Member',
        'email' => 'test@example.com',
        'contact' => '0712345678',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ]);

    $member = Member::where('email', 'test@example.com')->first();

    Notification::assertSentTo($member, MemberVerifyEmailNotification::class);
});

it('queues verification email after registration', function (): void {
    Queue::fake();

    $this->post(route('member.register'), [
        'name' => 'Test Member',
        'email' => 'queued@example.com',
        'contact' => '0712345678',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertRedirect(route('member.verify-email'));

    Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
        return $job->notification instanceof MemberVerifyEmailNotification;
    });
});

it('blocks dashboard without verified email', function (): void {
    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => null,
    ]);

    actingAs($member, 'member')
        ->get(route('member.dashboard'))
        ->assertRedirect(route('member.verify-email'));
});

it('verifies account via signed link', function (): void {
    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => null,
    ]);

    $url = URL::temporarySignedRoute(
        'member.verification.verify',
        now()->addMinutes(60),
        ['id' => $member->id, 'hash' => sha1((string) $member->email)]
    );

    actingAs($member, 'member')
        ->get($url)
        ->assertRedirect(route('member.dashboard'));

    expect($member->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('verifies account via the link sent in the notification', function (): void {
    Notification::fake();

    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => null,
    ]);

    $member->sendEmailVerificationNotification();

    $url = Notification::sent($member, MemberVerifyEmailNotification::class)
        ->first()
        ->toMail($member)
        ->actionUrl;

    actingAs($member, 'member')
        ->get($url)
        ->assertRedirect(route('member.dashboard'));

    expect($member->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('shows the login page', function (): void {
    get(route('member.login'))
        ->assertOk()
        ->assertViewIs('member.auth.index')
        ->assertViewHas('mode', 'login');
});

it('shows plans page for verified member', function (): void {
    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => now(),
    ]);

    actingAs($member, 'member')
        ->get(route('member.plans'))
        ->assertOk()
        ->assertViewIs('member.plans.index');
});

it('redirects unverified member away from plans page', function (): void {
    $member = Member::factory()->create([
        'password' => 'password',
        'email_verified_at' => null,
    ]);

    actingAs($member, 'member')
        ->get(route('member.plans'))
        ->assertRedirect(route('member.verify-email'));
});
