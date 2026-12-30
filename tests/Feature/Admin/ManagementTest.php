<?php

use App\Enums\Status;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Jobs\SendMemberPortalInvitation;
use App\Mail\MemberPortalInvitationMail;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Service;
use App\Services\Members\MemberImportService;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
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

it('requires only a name for a service', function (): void {
    Service::factory()->create();

    Livewire::test(ListServices::class)
        ->callAction('create', ['name' => null, 'description' => null])
        ->assertHasActionErrors(['name'])
        ->assertHasNoActionErrors(['description']);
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

it('creates a member from just a name and a phone number', function (): void {
    Livewire::test(CreateMember::class)
        ->fillForm(['name' => 'New Person', 'contact' => '0722000111'])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = Member::query()->where('name', 'New Person')->firstOrFail();

    expect($member->email)->toBeNull()
        ->and($member->gender)->toBeNull()
        ->and($member->status)->toBe(Status::Inactive)
        ->and($member->subscriptions()->count())->toBe(0);
});

it('still requires a name and a phone number', function (): void {
    Livewire::test(CreateMember::class)
        ->fillForm(['name' => null, 'contact' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'contact' => 'required']);
});

it('adds a member with a photo and no subscription from the one screen form', function (): void {
    Storage::fake('member_photos');

    Livewire::test(ListMembers::class)
        ->callAction('new_member', data: [
            'name' => 'Photo Person',
            'contact' => '0722000222',
            'photo' => UploadedFile::fake()->image('face.jpg'),
        ])
        ->assertHasNoActionErrors();

    $member = Member::query()->where('name', 'Photo Person')->firstOrFail();

    Storage::disk('member_photos')->assertExists((string) $member->photo);
    expect($member->subscriptions()->count())->toBe(0)
        ->and($member->status)->toBe(Status::Inactive);
});

it('sells a subscription from the same screen when a plan is picked', function (): void {
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    Livewire::test(ListMembers::class)
        ->callAction('new_member', data: ['name' => 'Paying Person', 'contact' => '0722000333', 'plan_id' => $plan->id])
        ->assertHasNoActionErrors();

    $member = Member::query()->where('name', 'Paying Person')->firstOrFail();

    expect($member->subscriptions()->count())->toBe(1)
        ->and((float) $member->subscriptions()->firstOrFail()->invoices()->firstOrFail()->total_amount)->toBe(200.0)
        ->and($member->status)->toBe(Status::Active);
});

it('invites a member added from the panel to set a password', function (Closure $create): void {
    Queue::fake();

    $create('invited@example.test');

    $member = Member::query()->where('email', 'invited@example.test')->firstOrFail();

    Queue::assertPushed(SendMemberPortalInvitation::class, fn (SendMemberPortalInvitation $job): bool => $job->memberId === $member->id);
})->with([
    'the one screen form' => fn (string $email) => Livewire::test(ListMembers::class)
        ->callAction('new_member', data: ['name' => 'Invited', 'contact' => '0722000555', 'email' => $email])
        ->assertHasNoActionErrors(),
    'the full page' => fn (string $email) => Livewire::test(CreateMember::class)
        ->fillForm(['name' => 'Invited', 'contact' => '0722000555', 'email' => $email])
        ->call('create')
        ->assertHasNoFormErrors(),
]);

it('sends no invitation to a member without an email', function (): void {
    Queue::fake();

    Livewire::test(ListMembers::class)
        ->callAction('new_member', data: ['name' => 'No Email', 'contact' => '0722000666'])
        ->assertHasNoActionErrors();

    Queue::assertNotPushed(SendMemberPortalInvitation::class);
});

it('writes the invitation in romanian when no language is set', function (): void {
    Mail::fake();
    $member = Member::factory()->create(['email' => 'ro@example.test', 'password' => null]);

    app()->setLocale('en');
    app()->call([new SendMemberPortalInvitation($member->id), 'handle']);

    Mail::assertSent(MemberPortalInvitationMail::class, fn (MemberPortalInvitationMail $mail): bool => $mail->locale === 'ro'
        && str_contains($mail->subjectLine, 'Configurează'));
});
