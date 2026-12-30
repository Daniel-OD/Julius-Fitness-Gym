<?php

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Widgets\Office\OfficeQuickActionsWidget;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Roles\RoleAccess;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function deskEmployee(): User
{
    (new EmployeeRoleSeeder)->run();
    $user = User::factory()->create()->assignRole('employee');
    actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('office'));

    return $user;
}

it('lets an employee add a member and sell a subscription for cash', function (): void {
    $employee = deskEmployee();
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    Livewire::test(OfficeQuickActionsWidget::class)
        ->callAction('newMember', [
            'name' => 'Ana Pop',
            'contact' => '0711111111',
            'plan_id' => $plan->id,
            'start_date' => today()->toDateString(),
            'paid_amount' => 200,
            'payment_method' => 'cash',
        ])
        ->assertHasNoErrors();

    $invoice = Invoice::sole();

    expect(Member::sole()->name)->toBe('Ana Pop')
        ->and($invoice->status->value)->toBe('paid')
        ->and($invoice->payment_method)->toBe('cash')
        ->and($invoice->transactions()->sole()->created_by)->toBe($employee->id);
});

it('adds a member without a subscription', function (): void {
    deskEmployee();

    Livewire::test(OfficeQuickActionsWidget::class)
        ->callAction('newMember', ['name' => 'Ion', 'contact' => '0722222222'])
        ->assertHasNoErrors();

    expect(Member::count())->toBe(1)->and(Invoice::count())->toBe(0);
});

it('sells a first subscription and then a renewal by card', function (): void {
    deskEmployee();
    $plan = Plan::factory()->create(['amount' => 150, 'days' => 30]);
    $member = Member::factory()->create();
    $sale = [
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => today()->toDateString(),
        'paid_amount' => 150,
        'payment_method' => 'card',
    ];

    Livewire::test(OfficeQuickActionsWidget::class)->callAction('sellSubscription', $sale)->assertHasNoErrors();
    $first = Subscription::sole();

    Livewire::test(OfficeQuickActionsWidget::class)
        ->callAction('sellSubscription', [...$sale, 'start_date' => $first->end_date->addDay()->toDateString()])
        ->assertHasNoErrors();

    expect(Subscription::latest('id')->first()->renewed_from_subscription_id)->toBe($first->id)
        ->and(Invoice::where('status', 'paid')->where('payment_method', 'card')->count())->toBe(2);
});

it('collects a balance, but never more than what is owed', function (): void {
    deskEmployee();
    $invoice = Invoice::factory()->create([
        'subscription_fee' => 100,
        'discount_amount' => 0,
        'paid_amount' => 0,
        'status' => 'issued',
        'due_date' => today()->addWeek(),
    ])->refresh();
    $due = (float) $invoice->due_amount;

    Livewire::test(OfficeQuickActionsWidget::class)
        ->callAction('takePayment', ['invoice_id' => $invoice->id, 'amount' => $due + 50, 'payment_method' => 'cash'])
        ->assertHasErrors();

    Livewire::test(OfficeQuickActionsWidget::class)
        ->callAction('takePayment', ['invoice_id' => $invoice->id, 'amount' => $due, 'payment_method' => 'card'])
        ->assertHasNoErrors();

    expect($invoice->refresh()->status->value)->toBe('paid')
        ->and((float) $invoice->due_amount)->toBe(0.0);
});

it('hides the desk actions when the owner turns them off', function (): void {
    deskEmployee();
    $role = Role::findByName('employee', 'web');
    $role->revokePermissionTo(RoleAccess::DESK_SALES);

    Livewire::test(OfficeQuickActionsWidget::class)
        ->assertActionHidden('newMember')
        ->assertActionHidden('sellSubscription')
        ->assertActionHidden('takePayment');
});

it('does not give employees any management permission', function (): void {
    $employee = deskEmployee();

    expect($employee->can('viewAny', Member::class))->toBeFalse()
        ->and($employee->can('create', Member::class))->toBeFalse()
        ->and($employee->can('create', Invoice::class))->toBeFalse();
});

it('grants the desk permission to an employee role that already exists', function (): void {
    $role = Role::findOrCreate('employee', 'web');

    (require database_path('migrations/2026_12_27_100000_allow_employees_to_sell_at_the_desk.php'))->up();

    expect($role->fresh()->hasPermissionTo(RoleAccess::DESK_SALES))->toBeTrue();
});

it('lets the owner switch desk sales off from the role screen', function (): void {
    (new EmployeeRoleSeeder)->run();
    Role::findOrCreate('super_admin', 'web');
    actingAs(User::factory()->create()->assignRole('super_admin'));
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $role = Role::findByName('employee', 'web');

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->assertFormSet(['desk_sales' => true])
        ->fillForm(['desk_sales' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()->hasPermissionTo(RoleAccess::DESK_SALES))->toBeFalse()
        ->and($role->fresh()->hasPermissionTo('Create:CheckIn'))->toBeTrue();
});

it('calls the number "Telefon" and words the photo field for a phone', function (): void {
    deskEmployee();
    app()->setLocale('ro');

    Livewire::test(OfficeQuickActionsWidget::class)
        ->mountAction('newMember')
        ->assertMountedActionModalSee('Telefon')
        ->assertMountedActionModalSee('Fă o poză sau alege una')
        ->assertMountedActionModalDontSee('Trage și plasează');
});

it('lays out the desk tiles with the most frequent first and closing the day apart', function (): void {
    deskEmployee();

    Livewire::test(OfficeQuickActionsWidget::class)
        ->assertSeeInOrder([
            __('app.reception.open_scanner'),
            __('app.checkins.manual_checkin'),
            __('app.desk.new'),
            __('app.desk.sell'),
            __('app.products.sell'),
            __('app.desk.take'),
            'jf-desk-closing',
            __('app.closing.title'),
        ], false);
});
