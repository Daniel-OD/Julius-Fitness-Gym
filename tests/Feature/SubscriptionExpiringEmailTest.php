<?php

use App\Contracts\SettingsRepository;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Jobs\SendSubscriptionExpiringEmail;
use App\Jobs\SendSubscriptionExpiryNotification;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\artisan;

afterEach(fn () => app(SettingsRepository::class)->setTestOverride(null));

function expiryEmailSettings(bool $enabled, bool $automatic, string $locale = 'ro'): void
{
    app(SettingsRepository::class)->setTestOverride([
        'general' => ['locale' => $locale, 'gym_name' => 'Julius Gym'],
        'notifications' => ['email' => ['enabled' => $enabled, 'subscription_expiring' => $automatic]],
    ]);
}

function expiringMemberSubscription(int $daysLeft, string $status = 'ongoing'): Subscription
{
    return Subscription::factory()->create([
        'member_id' => Member::factory()->create(['email' => 'membru@example.test', 'status' => 'active'])->id,
        'plan_id' => Plan::factory()->create(['days' => 30, 'status' => 'active'])->id,
        'start_date' => today()->subDays(20)->toDateString(),
        'end_date' => today()->addDays($daysLeft)->toDateString(),
        'status' => $status,
    ])->load(['member', 'plan']);
}

it('queues the member reminder 7 and 3 days before expiry when switched on', function (int $days): void {
    expiryEmailSettings(enabled: true, automatic: true);
    $subscription = expiringMemberSubscription($days);
    Bus::fake();

    app()->call([new SendSubscriptionExpiryNotification($subscription->id, $days), 'handle']);

    Bus::assertDispatchedTimes(SendSubscriptionExpiringEmail::class, 1);
})->with([7, 3]);

it('queues no member reminder when a switch is off', function (bool $enabled, bool $automatic): void {
    expiryEmailSettings($enabled, $automatic);
    $subscription = expiringMemberSubscription(7);
    Bus::fake();

    app()->call([new SendSubscriptionExpiryNotification($subscription->id, 7), 'handle']);

    Bus::assertNotDispatched(SendSubscriptionExpiringEmail::class);
})->with([[false, true], [true, false], [false, false]]);

it('queues no member reminder on the other trigger days', function (int $days): void {
    expiryEmailSettings(enabled: true, automatic: true);
    $subscription = expiringMemberSubscription($days);
    Bus::fake();

    app()->call([new SendSubscriptionExpiryNotification($subscription->id, $days), 'handle']);

    Bus::assertNotDispatched(SendSubscriptionExpiringEmail::class);
})->with([1, 0]);

it('sends one email in the gym language', function (): void {
    expiryEmailSettings(enabled: true, automatic: false);
    $subscription = expiringMemberSubscription(3);
    Mail::fake();

    app()->call([new SendSubscriptionExpiringEmail($subscription->member, $subscription, 3), 'handle']);

    Mail::assertSentCount(1);
    Mail::assertSent(SubscriptionExpiringMail::class, fn (SubscriptionExpiringMail $mail): bool => $mail->hasTo('membru@example.test')
        && $mail->locale === 'ro'
        && $mail->subjectLine === __('app.emails.subscription_expiring_subject', ['days' => 3, 'gym' => 'Julius Gym'], 'ro'));
});

it('says the subscription expires today on the last day', function (): void {
    expiryEmailSettings(enabled: true, automatic: false);
    $subscription = expiringMemberSubscription(0);

    $html = (new SubscriptionExpiringMail($subscription, 'x', 'Julius Gym', '', '', 'Ana', 0))->locale('ro')->render();

    expect($html)->toContain('expiră astăzi');
});

it('sends nothing when email is off, even from a job already queued', function (): void {
    expiryEmailSettings(enabled: false, automatic: true);
    $subscription = expiringMemberSubscription(3);
    Mail::fake();

    app()->call([new SendSubscriptionExpiringEmail($subscription->member, $subscription, 3), 'handle']);

    Mail::assertNothingOutgoing();
});

it('tells staff that email is off instead of queueing a reminder', function (): void {
    expiryEmailSettings(enabled: false, automatic: false);
    $subscription = expiringMemberSubscription(3);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'ViewAny:Subscription', 'guard_name' => 'web']);
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole('super_admin');
    $user->givePermissionTo('ViewAny:Subscription');
    Bus::fake();

    Livewire::actingAs($user)
        ->test(ListSubscriptions::class)
        ->callTableBulkAction('notify_expiration', [$subscription])
        ->assertNotified(__('app.notifications.emails_disabled'));

    Bus::assertNotDispatched(SendSubscriptionExpiringEmail::class);
});

it('has one scheduled command for expiry reminders', function (): void {
    artisan('schedule:list')
        ->expectsOutputToContain('gym:subscription-expiry-notifications')
        ->doesntExpectOutputToContain('gym:send-expiring-emails')
        ->assertSuccessful();
});
