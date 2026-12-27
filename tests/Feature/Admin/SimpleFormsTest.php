<?php

use App\Filament\Resources\Enquiries\Pages\CreateEnquiry;
use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Enquiry;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    actingAs(adminPanelUser());
});

it('saves an enquiry from just a name and a phone number', function (): void {
    Livewire::test(CreateEnquiry::class)
        ->fillForm(['name' => 'Ana Scurt', 'contact' => '0700111222'])
        ->call('create')
        ->assertHasNoFormErrors();

    $enquiry = Enquiry::query()->where('name', 'Ana Scurt')->sole();

    expect($enquiry->user_id)->toBe(auth()->id())
        ->and($enquiry->followUps()->sole()->schedule_date->toDateString())->toBe(now()->addDay()->toDateString());
});

it('adds a staff account without personal details', function (): void {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Coleg Nou',
            'email' => 'coleg.nou@example.ro',
            'password' => 'Parola-Test-123',
            'password_confirmation' => 'Parola-Test-123',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::query()->where('email', 'coleg.nou@example.ro')->exists())->toBeTrue();
});

it('keeps the address when a member is added from the full page', function (): void {
    Livewire::test(CreateMember::class)
        ->fillForm(['name' => 'Ion Adresa', 'contact' => '0700333444', 'address' => 'Str. Principală 1'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Member::query()->where('name', 'Ion Adresa')->sole()->address)->toBe('Str. Principală 1');
});

it('records the whole invoice as paid with one click', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 150, 'days' => 30]);

    $page = Livewire::test(CreateSubscription::class)
        ->fillForm(['member_id' => $member->id, 'plan_id' => $plan->id]);

    $invoiceKey = array_key_first($page->get('data.invoices'));

    $page->callFormComponentAction("invoices.{$invoiceKey}.paid_amount", 'payInFull')
        ->call('create')
        ->assertHasNoFormErrors();

    $invoice = Subscription::query()->where('member_id', $member->id)->sole()->invoices()->sole();

    expect((float) $invoice->paid_amount)->toBe((float) $invoice->total_amount)
        ->and((float) $invoice->due_amount)->toBe(0.0)
        ->and($invoice->number)->not->toBeEmpty()
        ->and($invoice->due_date)->not->toBeNull();
});
