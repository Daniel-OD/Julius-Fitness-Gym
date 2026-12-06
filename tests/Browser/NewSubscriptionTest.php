<?php

use App\Contracts\SettingsRepository;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;

beforeEach(function (): void {
    $settings = json_decode((string) file_get_contents(storage_path('data/settingsData.json.example')), true);
    $settings['general']['locale'] = 'en';
    $settings['charges']['taxes'] = 0;

    app(SettingsRepository::class)->put($settings);
});

it('sells a partly paid subscription to an existing member', function (): void {
    $admin = adminPanelUser();
    $member = Member::factory()->create(['name' => 'Browser Member']);
    $plan = Plan::factory()->create(['name' => 'Browser Plan', 'code' => 'BRW1', 'amount' => 200, 'days' => 30, 'status' => 'active']);

    $page = visit('/staff/login');

    $page->fill('[id="form.email"]', $admin->email)
        ->fill('[id="form.password"]', 'password')
        ->click('button[type="submit"]')
        ->wait(3)
        ->navigate('/admin/subscriptions/create')
        ->select('[id="form.member_id"]', (string) $member->id)
        ->wait(1)
        ->click('Select plan')
        ->typeSlowly('.fi-select-input-search-ctn input', 'Browser')
        ->wait(2)
        ->click('[role="option"]')
        ->wait(2)
        ->assertValue('input[id$=".total_amount"]', '200')
        ->fill('input[id$=".paid_amount"]', '80')
        ->keys('input[id$=".paid_amount"]', 'Tab')
        ->wait(2)
        ->assertValue('input[id$=".due_amount"]', '120')
        ->press('button[type="submit"]:has-text("Create")')
        ->wait(4)
        ->assertNoJavaScriptErrors();

    expect(Subscription::query()->where('member_id', $member->id)->where('plan_id', $plan->id)->count())->toBe(1)
        ->and(Invoice::query()->count())->toBe(1);

    $invoice = Invoice::query()->firstOrFail();

    expect((float) $invoice->total_amount)->toBe(200.0)
        ->and((float) $invoice->paid_amount)->toBe(80.0)
        ->and((float) $invoice->due_amount)->toBe(120.0)
        ->and((float) $invoice->tax)->toBe(0.0)
        ->and($invoice->status->value)->toBe('partial');
});
