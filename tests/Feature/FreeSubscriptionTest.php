<?php

use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Members\MemberOnboardingService;
use App\Services\Subscriptions\SubscriptionRenewalService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function freeSubscriptionUser(string $roleName): User
{
    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

    foreach (['ViewAny:Subscription', 'View:Subscription', 'Create:Subscription'] as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false])->assignRole($role);
    actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    return $user;
}

it('lets an administrator give a free subscription without an invoice', function (): void {
    $administrator = freeSubscriptionUser('super_admin');
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    Livewire::test(CreateSubscription::class)
        ->fillForm(['member_id' => $member->id, 'plan_id' => $plan->id, 'start_date' => today()->toDateString()])
        ->fillForm(['is_free' => true, 'free_reason' => 'Premiu concurs'])
        ->call('create')
        ->assertHasNoFormErrors();

    $subscription = Subscription::sole();

    expect($subscription->is_free)->toBeTrue()
        ->and($subscription->free_reason)->toBe('Premiu concurs')
        ->and((float) $subscription->free_value)->toBe(200.0)
        ->and($subscription->free_granted_by)->toBe($administrator->id)
        ->and($subscription->free_granted_at)->not->toBeNull()
        ->and($subscription->status->value)->toBe('ongoing')
        ->and(Invoice::count())->toBe(0)
        ->and(Subscription::query()->withoutInvoices()->count())->toBe(0);
});

it('requires a reason for a free subscription', function (): void {
    freeSubscriptionUser('super_admin');
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    Livewire::test(CreateSubscription::class)
        ->fillForm(['member_id' => $member->id, 'plan_id' => $plan->id, 'start_date' => today()->toDateString()])
        ->fillForm(['is_free' => true])
        ->call('create')
        ->assertHasFormErrors(['free_reason' => 'required']);

    expect(Subscription::count())->toBe(0);
});

it('does not offer free subscriptions to someone who is not an administrator', function (): void {
    freeSubscriptionUser('receptionist');

    Livewire::test(CreateSubscription::class)
        ->assertFormFieldHidden('is_free')
        ->assertFormFieldHidden('free_reason');
});

it('adds a new member with a free subscription and no invoice', function (): void {
    freeSubscriptionUser('super_admin');
    $plan = Plan::factory()->create(['amount' => 150, 'days' => 30]);

    app(MemberOnboardingService::class)->create([
        'name' => 'Ana Pop',
        'contact' => '0711111111',
        'plan_id' => $plan->id,
        'start_date' => today()->toDateString(),
        'is_free' => true,
        'free_reason' => 'Cadou',
    ]);

    expect(Subscription::sole()->is_free)->toBeTrue()
        ->and(Invoice::count())->toBe(0);
});

it('renews a subscription as a gift without an invoice', function (): void {
    freeSubscriptionUser('super_admin');
    $plan = Plan::factory()->create(['amount' => 150, 'days' => 30]);
    $previous = Subscription::factory()->create(['plan_id' => $plan->id]);

    $result = app(SubscriptionRenewalService::class)->renew($previous, [
        'plan_id' => $plan->id,
        'start_date' => today()->toDateString(),
        'is_free' => true,
        'free_reason' => 'Cadou',
    ]);

    expect($result['invoice'])->toBeNull()
        ->and($result['subscription']->is_free)->toBeTrue()
        ->and(Invoice::count())->toBe(0);
});
