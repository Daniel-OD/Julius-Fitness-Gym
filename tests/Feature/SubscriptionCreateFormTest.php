<?php

use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Models\Member;
use App\Models\Plan;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('creates a subscription with its invoice after a plan is picked', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(adminPanelUser());

    $member = Member::factory()->create(['status' => 'active']);
    $plan = Plan::factory()->create(['status' => 'active', 'amount' => 150, 'days' => 30]);

    $page = Livewire::test(CreateSubscription::class);
    $itemKeys = array_keys($page->get('data.invoices'));

    $page->set('data.member_id', $member->id)->set('data.plan_id', $plan->id);

    expect(array_keys($page->get('data.invoices')))->toBe($itemKeys)
        ->and((float) $page->get("data.invoices.{$itemKeys[0]}.subscription_fee"))->toBe(150.0);

    $page->set("data.invoices.{$itemKeys[0]}.payment_method", 'cash')
        ->call('create')
        ->assertHasNoFormErrors();

    $subscription = $member->subscriptions()->sole();

    expect($subscription->invoices()->sole()->subscription_fee)->toEqual(150);
});
