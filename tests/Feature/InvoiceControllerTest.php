<?php

use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function invoiceViewer(): User
{
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $permission = Permission::firstOrCreate(['name' => 'View:Invoice', 'guard_name' => 'web']);

    $role->syncPermissions([$permission]);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return $user;
}

function makeRenderableInvoice(): Invoice
{
    $member = Member::factory()->create();
    $plan = Plan::factory()->create(['amount' => 150.0, 'days' => 30, 'status' => 'active']);
    $sub = Subscription::factory()->create([
        'member_id' => $member->id,
        'plan_id' => $plan->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(30)->toDateString(),
    ]);

    return Invoice::factory()->issued()->create([
        'subscription_id' => $sub->id,
        'number' => 'INV-TEST-'.uniqid(),
        'date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'subscription_fee' => 150.0,
        'total_amount' => 150.0,
        'due_amount' => 150.0,
        'paid_amount' => 0,
        'status' => 'issued',
    ]);
}

it('previews an invoice pdf inline for an authorized user', function (): void {
    $invoice = makeRenderableInvoice();

    $response = $this->actingAs(invoiceViewer())
        ->get(route('invoices.preview', $invoice));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

it('downloads an invoice pdf as an attachment for an authorized user', function (): void {
    $invoice = makeRenderableInvoice();

    $response = $this->actingAs(invoiceViewer())
        ->get(route('invoices.download', $invoice));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment');
});

it('forbids previewing an invoice for a user without the view permission', function (): void {
    $invoice = makeRenderableInvoice();
    $user = User::factory()->create(['must_change_password' => false]);

    $this->actingAs($user)
        ->get(route('invoices.preview', $invoice))
        ->assertForbidden();
});

it('returns unprocessable when the invoice is missing required data', function (): void {
    $invoice = makeRenderableInvoice();
    $invoice->update(['subscription_fee' => 0, 'discount_amount' => 0, 'paid_amount' => 0]);

    $this->actingAs(invoiceViewer())
        ->get(route('invoices.preview', $invoice))
        ->assertStatus(422);
});
