<?php

use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Closing\DayLedger;
use App\Services\Members\MemberPersonalData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('never deletes an invoice permanently, directly or through its parents', function (): void {
    $invoice = Invoice::factory()->create();
    $subscription = $invoice->subscription;
    $member = $subscription->member;
    $plan = $subscription->plan;

    foreach ([$invoice, $subscription, $member, $plan] as $record) {
        $record->delete();

        expect($record->forceDelete())->toBeFalse();
    }

    expect(Invoice::withTrashed()->count())->toBe(1);
});

it('still deletes a member without invoices for good', function (): void {
    $member = Member::factory()->create();
    Subscription::factory()->for($member)->create();

    expect($member->forceDelete())->toBeTrue()
        ->and(Member::withTrashed()->find($member->id))->toBeNull();
});

it('erases personal data for a privacy request and keeps the name on the invoices', function (): void {
    $invoice = Invoice::factory()->create();
    $member = $invoice->subscription->member;
    $name = $member->name;

    app(MemberPersonalData::class)->erase($member);
    $erased = Member::withTrashed()->findOrFail($member->id);

    expect($erased->trashed())->toBeTrue()
        ->and($erased->name)->toBe($name)
        ->and([$erased->email, $erased->contact, $erased->address, $erased->dob, $erased->health_issue])->each->toBeNull()
        ->and(Invoice::count())->toBe(1);
});

it('keeps a cancellation final, signed and visible to the accountant', function (): void {
    $user = User::factory()->create();
    actingAs($user);
    $invoice = Invoice::factory()->create(['paid_amount' => 0]);

    $invoice->update(['status' => 'cancelled', 'cancel_reason' => 'dublură']);
    $invoice->update(['status' => 'issued']);
    $today = today()->toDateString();

    expect($invoice->fresh()->status->value)->toBe('cancelled')
        ->and($invoice->fresh()->cancelled_by)->toBe($user->id)
        ->and(app(DayLedger::class)->entries($today, $today)->firstWhere('kind', 'cancelled_invoice')['note'])->toBe('dublură');
});

it('counts the day by the Romanian clock', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-27 22:30:00', 'UTC'));

    expect(today()->toDateString())->toBe('2026-12-28');
});

it('moves stored UTC times to Romanian time, winter and summer', function (): void {
    $invoice = Invoice::factory()->create(['paid_amount' => 0, 'date' => '2026-07-01']);
    $winter = InvoiceTransaction::create(['invoice_id' => $invoice->id, 'type' => 'payment', 'amount' => 1, 'occurred_at' => '2026-01-15 23:30:00']);
    $summer = InvoiceTransaction::create(['invoice_id' => $invoice->id, 'type' => 'payment', 'amount' => 1, 'occurred_at' => '2026-07-15 12:00:00']);

    (require database_path('migrations/2026_12_30_000000_convert_stored_times_to_romanian_time.php'))->up();

    $stored = fn (int $id): string => (string) DB::table('invoice_transactions')->where('id', $id)->value('occurred_at');

    expect($stored($winter->id))->toBe('2026-01-16 01:30:00')
        ->and($stored($summer->id))->toBe('2026-07-15 15:00:00')
        ->and($invoice->fresh()->date->toDateString())->toBe('2026-07-01');
});
