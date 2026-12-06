<?php

use App\Filament\Livewire\SidebarQuickActions;
use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

function quickActionUser(string $role): User
{
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

it('offers no quick action to a signed-out visitor', function (string $action): void {
    Livewire::test(SidebarQuickActions::class)->assertActionHidden($action);
})->with(['new_member', 'manual_checkin', 'new_lead']);

it('offers no quick action to a user without the matching permission', function (string $role): void {
    actingAs(quickActionUser($role));

    Livewire::test(SidebarQuickActions::class)
        ->assertActionHidden('new_member')
        ->assertActionHidden('manual_checkin')
        ->assertActionHidden('new_lead');
})->with(['client', 'trainee']);

it('keeps the quick actions for a super admin', function (): void {
    actingAs(quickActionUser('super_admin'));

    Livewire::test(SidebarQuickActions::class)
        ->assertActionVisible('new_member')
        ->assertActionVisible('manual_checkin')
        ->assertActionVisible('new_lead');
});

it('does not let a signed-out visitor check a member in', function (): void {
    $member = Member::factory()->create();
    Subscription::factory()->create(['member_id' => $member->id, 'start_date' => today()->subDay(), 'end_date' => today()->addMonth(), 'status' => 'ongoing']);

    Livewire::test(SidebarQuickActions::class)
        ->call('openDashboardQuickAction', 'manual_checkin')
        ->set('mountedActions.0.data.member_id', $member->id)
        ->call('callMountedAction');

    expect(CheckIn::query()->count())->toBe(0);
});

it('sends a client with a temporary password only to the password page', function (string $url): void {
    $user = quickActionUser('client');
    $user->forceFill(['must_change_password' => true])->save();

    actingAs($user);

    get($url)->assertRedirect(route('filament.admin.pages.force-password-change'));
})->with(['/admin/dashboard', '/admin/members']);
