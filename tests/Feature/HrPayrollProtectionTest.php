<?php

use App\Enums\LeaveStatus;
use App\Enums\PayrollPeriodStatus;
use App\Filament\Resources\Leaves\Pages\ListLeaves;
use App\Models\Leave;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\StaffProfile;
use App\Services\Hr\PayrollService;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('leaves an approved or paid period untouched', function (PayrollPeriodStatus $status): void {
    $profile = StaffProfile::factory()->create(['base_salary' => 3000]);
    $service = app(PayrollService::class);
    $period = $service->generatePeriod(6, 2026);
    $period->update(['status' => $status]);
    $gross = $period->items()->sole()->gross;

    $profile->update(['base_salary' => 9000]);
    StaffProfile::factory()->create();

    $service->generatePeriod(6, 2026);
    $service->approvePeriod($period->fresh(), adminPanelUser());

    expect($period->fresh()->status)->toBe($status)
        ->and($period->items()->sole()->gross)->toBe($gross)
        ->and((float) $period->items()->sole()->base_salary)->toBe(3000.0);
})->with([PayrollPeriodStatus::Approved, PayrollPeriodStatus::Paid]);

it('brings back a deleted approved period without recalculating it', function (): void {
    StaffProfile::factory()->create();
    $service = app(PayrollService::class);
    $period = $service->approvePeriod($service->generatePeriod(6, 2026), adminPanelUser());
    $period->delete();
    StaffProfile::factory()->create();

    $service->generatePeriod(6, 2026);

    $restored = PayrollPeriod::query()->sole();

    expect($restored->status)->toBe(PayrollPeriodStatus::Approved)
        ->and($restored->items()->count())->toBe(1);
});

it('excludes deleted staff from new periods and keeps their old payroll', function (string $deleted): void {
    $leaver = StaffProfile::factory()->create();
    StaffProfile::factory()->create();
    $service = app(PayrollService::class);
    $old = $service->approvePeriod($service->generatePeriod(5, 2026), adminPanelUser());

    $deleted === 'profile' ? $leaver->delete() : $leaver->user->delete();

    $new = $service->generatePeriod(6, 2026);

    expect($old->items()->count())->toBe(2)
        ->and($new->items->pluck('user_id'))->not->toContain($leaver->user_id)
        ->and($new->items)->toHaveCount(1)
        ->and(PayrollItem::query()->where('user_id', $leaver->user_id)->count())->toBe(1);
})->with(['profile', 'user']);

it('does not let anyone approve their own leave', function (): void {
    $admin = adminPanelUser();
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $own = Leave::factory()->for($admin)->create(['status' => LeaveStatus::Pending]);
    $other = Leave::factory()->create(['status' => LeaveStatus::Pending]);

    Livewire::test(ListLeaves::class)
        ->assertTableActionHidden('approve', $own)
        ->callTableAction('approve', $other);

    expect($other->fresh()->status)->toBe(LeaveStatus::Approved)
        ->and(fn () => $own->update(['status' => LeaveStatus::Approved]))->toThrow(ValidationException::class)
        ->and($own->fresh()->status)->toBe(LeaveStatus::Pending);
});

it('does not let anyone reshape their own approved leave', function (): void {
    $admin = adminPanelUser();
    $leave = Leave::factory()->for($admin)->create(['status' => LeaveStatus::Approved, 'days' => 1]);
    $this->actingAs($admin);

    expect(fn () => $leave->update(['days' => 20]))->toThrow(ValidationException::class);
});

it('ignores a status change submitted through the edit form for own leave', function (): void {
    $admin = adminPanelUser();
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $own = Leave::factory()->for($admin)->create(['status' => LeaveStatus::Pending]);

    Livewire::test(ListLeaves::class)
        ->callTableAction('edit', $own, ['status' => LeaveStatus::Approved->value]);

    expect($own->fresh()->status)->toBe(LeaveStatus::Pending);
});
