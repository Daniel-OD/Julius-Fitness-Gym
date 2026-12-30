<?php

use App\Models\CheckIn;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Subscription;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

it('keeps gym visits for one year', function (): void {
    $member = Member::factory()->create();
    $subscription = Subscription::factory()->for($member)->create();
    $visit = fn (string $when): CheckIn => CheckIn::factory()->create([
        'member_id' => $member->id,
        'subscription_id' => $subscription->id,
        'checked_in_at' => now()->modify($when),
    ]);
    $old = $visit('-13 months');
    $recent = $visit('-11 months');

    artisan('gym:prune-personal-data')->assertSuccessful();

    expect(CheckIn::withTrashed()->find($old->id))->toBeNull()
        ->and(CheckIn::find($recent->id))->not->toBeNull()
        ->and(Member::find($member->id))->not->toBeNull();
});

it('removes former members and enquiries after five years', function (): void {
    $former = Member::factory()->create();
    Subscription::factory()->for($former)->create(['start_date' => today(), 'end_date' => today()->addMonth()]);
    // Named explicitly: the subscription factory otherwise reuses an existing member.
    $invoiced = Member::factory()->create();
    $subscription = Subscription::factory()->for($invoiced)->create(['start_date' => today(), 'end_date' => today()->addMonth()]);
    Invoice::factory()->for($subscription)->create();
    $loyal = Member::factory()->create();
    Subscription::factory()->for($loyal)->create(['start_date' => today(), 'end_date' => today()->addYears(4)]);
    $enquiry = Enquiry::factory()->create();

    travel(5)->years();
    travel(2)->months();
    artisan('gym:prune-personal-data')->assertSuccessful();

    expect(Member::withTrashed()->find($former->id))->toBeNull()
        ->and(Member::withTrashed()->findOrFail($invoiced->id)->email)->toBeNull()
        ->and(Member::findOrFail($loyal->id)->email)->not->toBeNull()
        ->and(Enquiry::withTrashed()->find($enquiry->id))->toBeNull()
        ->and(Invoice::count())->toBe(1);
});

it('deletes stored health notes and nothing else', function (): void {
    $member = Member::factory()->create(['health_issue' => 'astm']);

    (require database_path('migrations/2026_12_30_400000_delete_stored_health_notes.php'))->up();

    $fresh = $member->fresh();
    expect($fresh->health_issue)->toBeNull()
        ->and($fresh->email)->toBe($member->email)
        ->and($fresh->name)->toBe($member->name);
});
