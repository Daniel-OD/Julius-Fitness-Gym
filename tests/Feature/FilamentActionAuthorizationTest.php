<?php

use App\Enums\LeaveStatus;
use App\Filament\Livewire\SidebarQuickActions;
use App\Filament\Resources\Leaves\Pages\ListLeaves;
use App\Filament\Resources\PayrollPeriods\Pages\ListPayrollPeriods;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Models\Leave;
use App\Models\Sale;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function panelStaffWith(string ...$permissions): User
{
    $role = Role::firstOrCreate(['name' => 'limited_staff', 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return $user;
}

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('does not let a view-only user approve or reject leave', function (): void {
    $leave = Leave::factory()->create(['status' => LeaveStatus::Pending]);

    Livewire::actingAs(panelStaffWith('ViewAny:Leave', 'View:Leave'))
        ->test(ListLeaves::class)
        ->assertActionHidden(TestAction::make('approve')->table($leave))
        ->assertActionHidden(TestAction::make('reject')->table($leave));
});

it('lets a user who may update leave approve it', function (): void {
    $leave = Leave::factory()->create(['status' => LeaveStatus::Pending]);

    Livewire::actingAs(panelStaffWith('ViewAny:Leave', 'View:Leave', 'Update:Leave'))
        ->test(ListLeaves::class)
        ->callAction(TestAction::make('approve')->table($leave));

    expect($leave->fresh()->status)->toBe(LeaveStatus::Approved);
});

it('does not let a view-only user generate payroll', function (): void {
    Livewire::actingAs(panelStaffWith('ViewAny:PayrollPeriod'))
        ->test(ListPayrollPeriods::class)
        ->assertActionHidden('generate');
});

it('does not let a view-only user cancel a sale', function (): void {
    $sale = Sale::factory()->create(['status' => 'completed']);

    Livewire::actingAs(panelStaffWith('ViewAny:Sale', 'View:Sale'))
        ->test(ListSales::class)
        ->assertActionHidden(TestAction::make('cancel')->table($sale))
        ->selectTableRecords([$sale->id])
        ->callAction(TestAction::make('cancel_selected')->table()->bulk());

    expect($sale->fresh()->status->value)->toBe('completed');
});

it('hides dashboard quick actions the user has no permission for', function (): void {
    Livewire::actingAs(panelStaffWith())
        ->test(SidebarQuickActions::class)
        ->assertActionHidden('new_member')
        ->assertActionHidden('manual_checkin')
        ->assertActionHidden('new_sale');
});
