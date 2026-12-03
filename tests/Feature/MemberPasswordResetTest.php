<?php

use App\Contracts\SettingsRepository;
use App\Jobs\SendMemberPasswordResetLink;
use App\Jobs\SendPasswordResetEmail;
use App\Mail\MemberPasswordResetLinkMail;
use App\Mail\PasswordResetMail;
use App\Models\Member;
use App\Services\Members\MemberPasswordResetLink;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('renders member forgot password page', function (): void {
    get(route('member.password.request'))
        ->assertSuccessful()
        ->assertSee(__('app.member_portal.forgot_password_title'));
});

it('does not change the password when someone only knows the email', function (): void {
    Queue::fake();

    $member = Member::factory()->create(['password' => 'OldPassword1!']);

    post(route('member.password.email'), ['email' => $member->email])
        ->assertRedirect()
        ->assertSessionHas('status', __('app.member_portal.password_reset_sent'));

    expect(Hash::check('OldPassword1!', (string) $member->fresh()->password))->toBeTrue();

    Queue::assertPushed(SendMemberPasswordResetLink::class, fn (SendMemberPasswordResetLink $job): bool => $job->memberId === $member->id);
    Queue::assertNotPushed(SendPasswordResetEmail::class);
});

it('limits how many reset emails one member can receive', function (): void {
    Queue::fake();
    $member = Member::factory()->create();

    foreach (range(1, 5) as $attempt) {
        post(route('member.password.email'), ['email' => $member->email])->assertSessionHas('status');
    }

    Queue::assertPushed(SendMemberPasswordResetLink::class, 3);
});

it('emails a reset link that ignores a forged request host', function (): void {
    Mail::fake();
    $member = Member::factory()->create();
    URL::forceRootUrl('https://attacker.example');

    new SendMemberPasswordResetLink($member->id)->handle(app(SettingsRepository::class));

    Mail::assertSent(MemberPasswordResetLinkMail::class, fn (MemberPasswordResetLinkMail $mail): bool => $mail->hasTo($member->email)
        && str_starts_with($mail->resetUrl, rtrim((string) config('app.url'), '/').'/member/reset-password/'));
});

it('resets the password through the signed link only once', function (): void {
    $member = Member::factory()->create(['password' => 'OldPassword1!']);
    $url = app(MemberPasswordResetLink::class)->for($member);

    get($url)->assertOk()->assertSee('name="password"', false);
    post($url, ['password' => 'New-password-123', 'password_confirmation' => 'New-password-123'])
        ->assertRedirect(route('member.dashboard'));

    expect(Hash::check('New-password-123', (string) $member->fresh()->password))->toBeTrue();
    assertAuthenticatedAs($member, 'member');

    auth('member')->logout();
    post($url, ['password' => 'Other-password-123', 'password_confirmation' => 'Other-password-123'])->assertForbidden();
});

it('rejects unsigned, tampered, foreign and expired reset links', function (): void {
    $member = Member::factory()->create(['password' => 'OldPassword1!']);
    $other = Member::factory()->create(['password' => 'OldPassword1!']);
    $url = app(MemberPasswordResetLink::class)->for($member);
    $payload = ['password' => 'New-password-123', 'password_confirmation' => 'New-password-123'];

    post('/member/reset-password/'.$member->id, $payload)->assertForbidden();
    post(str_replace('/reset-password/'.$member->id, '/reset-password/'.$other->id, $url), $payload)->assertForbidden();

    $this->travel(61)->minutes();
    post($url, $payload)->assertForbidden();

    expect(Hash::check('OldPassword1!', (string) $member->fresh()->password))->toBeTrue()
        ->and(Hash::check('OldPassword1!', (string) $other->fresh()->password))->toBeTrue();
    assertGuest('member');
});

it('returns generic success message for unknown member email', function (): void {
    Queue::fake();

    post(route('member.password.email'), ['email' => 'missing@example.com'])
        ->assertRedirect()
        ->assertSessionHas('status', __('app.member_portal.password_reset_sent'));

    Queue::assertNothingPushed();
});

it('sends member password reset email with new password', function (): void {
    Mail::fake();

    $member = Member::factory()->create();

    new SendPasswordResetEmail(
        recipientType: 'member',
        recipientId: $member->id,
        plainPassword: 'GeneratedPass1',
    )->handle(app(SettingsRepository::class));

    Mail::assertSent(PasswordResetMail::class, fn (PasswordResetMail $mail): bool => $mail->hasTo($member->email)
        && $mail->plainPassword === 'GeneratedPass1'
        && $mail->loginUrl === route('member.login'));
});
