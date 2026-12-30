<?php

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Jobs\SendInvoiceIssuedEmail;
use App\Jobs\SendInvoicePaymentReceiptEmail;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function invoiceAdmin(): User
{
    $permissions = [
        'ViewAny:Invoice', 'View:Invoice', 'Create:Invoice', 'Update:Invoice',
    ];

    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $role->syncPermissions($permissions);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return $user;
}

function makeInvoiceForTable(float $fee = 150.0, string $status = 'issued'): Invoice
{
    $member = Member::factory()->create(['email' => 'member@example.test']);
    $plan = Plan::factory()->create(['amount' => $fee, 'days' => 30, 'status' => 'active']);
    $sub = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(30)->toDateString(),
    ]);

    return Invoice::factory()->create([
        'subscription_id' => $sub->id,
        'number' => 'INV-TEST-'.uniqid(),
        'date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'subscription_fee' => $fee,
        'total_amount' => $fee,
        'due_amount' => $fee,
        'paid_amount' => 0,
        'status' => $status,
    ]);
}

// ─── add_payment ───────────────────────────────────────────────────────────

it('add_payment action records a payment and syncs invoice totals', function (): void {
    $invoice = makeInvoiceForTable(150.0);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('add_payment', $invoice, data: [
            'amount' => 100,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'payment_method' => 'cash',
        ]);

    $invoice->refresh();

    expect((float) $invoice->paid_amount)->toBe(100.0)
        ->and($invoice->status->value)->toBe('partial');
});

it('add_payment action rejects an amount above the due amount', function (): void {
    $invoice = makeInvoiceForTable(150.0);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('add_payment', $invoice, data: [
            'amount' => 999,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'payment_method' => 'cash',
        ])
        ->assertHasTableActionErrors(['amount']);

    expect((float) $invoice->fresh()->paid_amount)->toBe(0.0);
});

// ─── refund ─────────────────────────────────────────────────────────────────

it('refund action reduces paid amount and sets status to refund', function (): void {
    $invoice = makeInvoiceForTable(150.0, 'paid');
    $invoice->update(['paid_amount' => 150, 'due_amount' => 0]);
    InvoiceTransaction::create([
        'invoice_id' => $invoice->id,
        'type' => 'payment',
        'amount' => 150.0,
        'occurred_at' => now()->subHour(),
    ]);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('refund', $invoice, data: [
            'amount' => 150,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ]);

    $invoice->refresh();

    expect((float) $invoice->paid_amount)->toBe(0.0)
        ->and($invoice->status->value)->toBe('refund');
});

it('refund action rejects an amount above the paid amount', function (): void {
    $invoice = makeInvoiceForTable(150.0, 'paid');
    $invoice->update(['paid_amount' => 150, 'due_amount' => 0]);
    InvoiceTransaction::create([
        'invoice_id' => $invoice->id,
        'type' => 'payment',
        'amount' => 150.0,
        'occurred_at' => now()->subHour(),
    ]);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('refund', $invoice, data: [
            'amount' => 999,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->assertHasTableActionErrors(['amount']);

    expect((float) $invoice->fresh()->paid_amount)->toBe(150.0);
});

// ─── cancel_invoice ─────────────────────────────────────────────────────────

it('cancel_invoice action cancels an unpaid invoice', function (): void {
    $invoice = makeInvoiceForTable(150.0, 'issued');

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('cancel_invoice', $invoice, data: ['cancel_reason' => 'Greșeală']);

    expect($invoice->fresh()->status->value)->toBe('cancelled')
        ->and($invoice->fresh()->cancel_reason)->toBe('Greșeală')
        ->and($invoice->fresh()->cancelled_by)->not->toBeNull();
});

it('cancel_invoice action is hidden for an invoice with a recorded payment', function (): void {
    $invoice = makeInvoiceForTable(150.0, 'partial');
    $invoice->update(['paid_amount' => 50, 'due_amount' => 100]);
    InvoiceTransaction::create([
        'invoice_id' => $invoice->id,
        'type' => 'payment',
        'amount' => 50.0,
        'occurred_at' => now(),
    ]);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->assertTableActionHidden('cancel_invoice', $invoice);

    expect($invoice->fresh()->status->value)->toBe('partial');
});

// ─── email actions ───────────────────────────────────────────────────────────

it('email_invoice action queues the invoice issued email job', function (): void {
    Bus::fake();

    $invoice = makeInvoiceForTable(150.0, 'issued');
    $invoice->forceFill(['issued_at' => now()])->saveQuietly();

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('email_invoice', $invoice, data: [
            'to_email' => 'member@example.test',
        ]);

    Bus::assertDispatched(SendInvoiceIssuedEmail::class);
});

it('email_receipt action queues the payment receipt email job', function (): void {
    Bus::fake();

    $invoice = makeInvoiceForTable(150.0, 'paid');
    $invoice->forceFill(['issued_at' => now()])->saveQuietly();
    $invoice->update(['paid_amount' => 150, 'due_amount' => 0]);
    $transaction = InvoiceTransaction::create([
        'invoice_id' => $invoice->id,
        'type' => 'payment',
        'amount' => 150.0,
        'occurred_at' => now(),
    ]);

    Livewire::actingAs(invoiceAdmin())
        ->test(ListInvoices::class)
        ->callTableAction('email_receipt', $invoice, data: [
            'to_email' => 'member@example.test',
            'payment_transaction_id' => $transaction->id,
        ]);

    Bus::assertDispatched(SendInvoicePaymentReceiptEmail::class);
});
