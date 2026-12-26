<?php

use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(adminPanelUser());
});

it('puts the plan price on the existing invoice when a subscription is created', function (): void {
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    $page = Livewire::test(CreateSubscription::class)
        ->fillForm(['member_id' => $member->id, 'plan_id' => $plan->id]);

    $invoices = $page->get('data.invoices');

    expect($invoices)->toHaveCount(1)
        ->and((float) array_values($invoices)[0]['total_amount'])->toBe(200.0);

    $page->call('create')->assertHasNoFormErrors();

    expect(Invoice::query()->count())->toBe(1)
        ->and((float) Invoice::query()->value('total_amount'))->toBe(200.0)
        ->and((float) Invoice::query()->value('due_amount'))->toBe(200.0)
        ->and(Invoice::query()->firstOrFail()->status->value)->toBe('issued');
});

it('puts the plan price on the existing invoice on the new member page', function (): void {
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    $page = Livewire::test(CreateMember::class)->set('data.add_subscription', true);
    $subscriptionKey = array_key_first($page->get('data.subscriptions'));

    $page->set("data.subscriptions.{$subscriptionKey}.plan_id", $plan->id);

    $invoices = $page->get("data.subscriptions.{$subscriptionKey}.invoices");

    expect($invoices)->toHaveCount(1)
        ->and((float) array_values($invoices)[0]['total_amount'])->toBe(200.0);
});

it('saves the subscription switched on from the new member page', function (): void {
    $plan = Plan::factory()->create(['amount' => 200, 'days' => 30]);

    $page = Livewire::test(CreateMember::class)
        ->fillForm(['name' => 'New Person', 'contact' => '0722000444'])
        ->set('data.add_subscription', true);
    $subscriptionKey = array_key_first($page->get('data.subscriptions'));

    $page->set("data.subscriptions.{$subscriptionKey}.plan_id", $plan->id)
        ->call('create')
        ->assertHasNoFormErrors();

    $member = Member::query()->where('name', 'New Person')->firstOrFail();

    expect($member->subscriptions()->count())->toBe(1)
        ->and((float) Invoice::query()->value('total_amount'))->toBe(200.0);
});
