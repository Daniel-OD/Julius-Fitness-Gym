<?php

use App\Models\PayrollItem;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\Hr\PayrollPeriodPdfRenderer;
use App\Support\Hr\PayslipPdfRenderer;

it('renders payroll documents after the staff user has been deleted', function (): void {
    $user = User::factory()->create(['name' => 'Departed Colleague']);
    StaffProfile::factory()->for($user)->create();
    $item = PayrollItem::factory()->for($user)->create();

    $user->delete();

    $item = $item->fresh();

    expect($item->user?->name)->toBe('Departed Colleague')
        ->and(app(PayrollPeriodPdfRenderer::class)->render($item->period))->toStartWith('%PDF')
        ->and(app(PayslipPdfRenderer::class)->render($item))->toStartWith('%PDF');
});

it('renders payroll documents for a user without a staff profile', function (): void {
    $item = PayrollItem::factory()->create();

    expect(app(PayrollPeriodPdfRenderer::class)->render($item->period))->toStartWith('%PDF');
});
