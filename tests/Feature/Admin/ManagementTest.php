<?php

use App\Enums\Status;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Service;
use App\Services\Members\MemberImportService;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(adminPanelUser());
});

it('creates a service', function (): void {
    Service::factory()->create();

    Livewire::test(ListServices::class)
        ->callAction('create', ['name' => 'Pilates', 'description' => 'Group class'])
        ->assertHasNoActionErrors();

    expect(Service::query()->where('name', 'Pilates')->exists())->toBeTrue();
});

it('requires a name and description for a service', function (): void {
    Service::factory()->create();

    Livewire::test(ListServices::class)
        ->callAction('create', ['name' => null, 'description' => null])
        ->assertHasActionErrors(['name', 'description']);
});

it('creates a plan', function (): void {
    $service = Plan::factory()->create()->service;

    Livewire::test(ListPlans::class)
        ->callAction('create', ['name' => 'Summer', 'code' => 'SUM1', 'service_id' => $service->id, 'days' => 30, 'amount' => 200])
        ->assertHasNoActionErrors();

    expect(Plan::query()->where('code', 'SUM1')->value('days'))->toEqual(30);
});

it('refuses a plan that reuses a code', function (): void {
    $existing = Plan::factory()->create(['code' => 'DUP1']);

    Livewire::test(ListPlans::class)
        ->callAction('create', ['name' => 'Another', 'code' => 'DUP1', 'service_id' => $existing->service_id, 'days' => 30, 'amount' => 100])
        ->assertHasActionErrors(['code']);
});

it('records an expense', function (): void {
    Expense::factory()->create();

    Livewire::test(ListExpenses::class)
        ->callAction('create', ['name' => 'New treadmill', 'category' => 'other', 'amount' => 1500, 'date' => today()->toDateString(), 'status' => Status::Pending->value])
        ->assertHasNoActionErrors();

    expect(Expense::query()->where('name', 'New treadmill')->exists())->toBeTrue();
});

it('finds members by name in the list', function (): void {
    $wanted = Member::factory()->create(['name' => 'Zamfira Unique']);
    $other = Member::factory()->create(['name' => 'Someone Else']);

    Livewire::test(ListMembers::class)
        ->searchTable('Zamfira')
        ->assertCanSeeTableRecords([$wanted])
        ->assertCanNotSeeTableRecords([$other]);
});

it('filters members by the status tabs', function (): void {
    $active = Member::factory()->create(['status' => 'active']);
    $inactive = Member::factory()->create(['status' => 'inactive']);

    Livewire::test(ListMembers::class)
        ->set('activeTab', 'inactive')
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$active]);
});

it('prefills the edit form with the member details', function (): void {
    $member = Member::factory()->create(['name' => 'Prefilled Member', 'email' => 'prefilled@example.test']);

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->assertFormSet(['name' => 'Prefilled Member', 'email' => 'prefilled@example.test']);
});

it('refuses an email that belongs to another member', function (): void {
    Member::factory()->create(['email' => 'taken@example.test']);
    $member = Member::factory()->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->fillForm(['email' => 'taken@example.test'])
        ->call('save')
        ->assertHasFormErrors(['email']);
});

it('soft deletes a member from the edit page', function (): void {
    $member = Member::factory()->create();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])->callAction('delete');

    expect($member->fresh()->trashed())->toBeTrue();
});

it('saves an imported member without the details the spreadsheet does not carry', function (): void {
    app(MemberImportService::class)->importChunk([['row_number' => 2, 'name' => 'Imported Person', 'contact' => '0722111222']], 0, 'skip');
    $member = Member::query()->where('name', 'Imported Person')->firstOrFail();

    Livewire::test(EditMember::class, ['record' => $member->getRouteKey()])
        ->fillForm(['name' => 'Corrected Person'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->fresh()->name)->toBe('Corrected Person')
        ->and($member->fresh()->email)->toBeNull();
});

it('still requires the full details when a member is created', function (): void {
    Livewire::test(CreateMember::class)
        ->fillForm(['name' => 'New Person', 'email' => null, 'dob' => null, 'address' => null, 'country' => null, 'pincode' => null])
        ->call('create')
        ->assertHasFormErrors(['email' => 'required', 'dob' => 'required', 'address' => 'required', 'country' => 'required', 'pincode' => 'required']);
});
