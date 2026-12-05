<?php

use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\EmployeeRoleSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('admin pages', [
    'dashboard', 'settings', 'members', 'members/create', 'subscriptions', 'subscriptions/create', 'invoices',
    'plans', 'services', 'enquiries', 'enquiries/create', 'follow-ups', 'expenses', 'check-ins', 'users', 'users/create',
]);

it('loads every admin page for a super admin', function (string $page): void {
    Invoice::factory()->create();
    Enquiry::factory()->create();
    Expense::factory()->create();

    actingAs(adminPanelUser())->get("/admin/{$page}")->assertSuccessful();
})->with('admin pages');

it('loads the view and edit pages of a record', function (string $resource, Closure $record, array $pages): void {
    $id = $record()->getKey();
    actingAs(adminPanelUser());

    foreach ($pages as $suffix) {
        get("/admin/{$resource}/{$id}{$suffix}")->assertSuccessful();
    }
})->with([
    'member' => ['members', fn () => Member::factory()->create(), ['', '/edit']],
    'subscription' => ['subscriptions', fn () => Subscription::factory()->create(), ['', '/edit']],
    'invoice' => ['invoices', fn () => Invoice::factory()->create(), ['', '/edit']],
    'enquiry' => ['enquiries', fn () => Enquiry::factory()->create(), ['', '/edit']],
    'user' => ['users', fn () => User::factory()->create(), ['', '/edit']],
]);

it('sends guests from admin pages to the staff login', function (string $page): void {
    get("/admin/{$page}")->assertRedirect(route('filament.admin.auth.login'));
})->with('admin pages');

it('forbids admin pages to a user without a role', function (string $page): void {
    actingAs(User::factory()->create())->get("/admin/{$page}")->assertForbidden();
})->with('admin pages');

it('keeps front desk employees out of the admin pages', function (string $page): void {
    (new EmployeeRoleSeeder)->run();
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $response = actingAs($employee)->get("/admin/{$page}");

    expect($response->status())->not->toBe(200);
})->with('admin pages');

it('has no create page for records managed in modals', function (string $page): void {
    Plan::factory()->create();
    Service::factory()->create();

    actingAs(adminPanelUser())->get("/admin/{$page}/create")->assertNotFound();
})->with(['plans', 'services', 'expenses']);
