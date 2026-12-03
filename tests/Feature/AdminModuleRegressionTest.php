<?php

use App\Enums\BookingStatus;
use App\Enums\PayrollItemStatus;
use App\Enums\PayrollPeriodStatus;
use App\Filament\Resources\Attendances\Pages\ListAttendances;
use App\Filament\Resources\ClassBookings\Pages\ListClassBookings;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\PayrollPeriods\Pages\ListPayrollPeriods;
use App\Filament\Resources\Shifts\Pages\ListShifts;
use App\Filament\Resources\Shifts\Pages\ViewShift;
use App\Filament\Resources\StaffProfiles\Pages\ListStaffProfiles;
use App\Models\Attendance;
use App\Models\ClassBooking;
use App\Models\ClassSchedule;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\Shift;
use App\Models\StaffProfile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Classes\ClassBookingService;
use App\Services\Hr\PayrollService;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(adminPanelUser());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lists class bookings on every tab', function (): void {
    $upcoming = ClassBooking::factory()->create(['booked_date' => now()->addWeek()]);
    $cancelled = ClassBooking::factory()->cancelled()->create(['booked_date' => now()->subWeek()]);

    Livewire::test(ListClassBookings::class)
        ->assertCanSeeTableRecords([$upcoming])
        ->assertCanNotSeeTableRecords([$cancelled])
        ->set('activeTab', 'cancelled')
        ->assertCanSeeTableRecords([$cancelled])
        ->set('activeTab', 'past')
        ->assertCanSeeTableRecords([$cancelled])
        ->set('activeTab', 'today')
        ->assertOk()
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$upcoming, $cancelled]);
});

it('renders the days of a shift on the list and view pages', function (): void {
    $shift = Shift::factory()->create(['days_of_week' => [1, 2]]);
    $expected = __('app.hr.days_of_week.1');

    Livewire::test(ListShifts::class)->assertOk()->assertSee($expected);
    Livewire::test(ViewShift::class, ['record' => $shift->id])->assertOk()->assertSee($expected);
});

it('redirects away from the forced password change page when no change is needed', function (): void {
    $this->get(route('filament.admin.pages.force-password-change'))->assertRedirect();
});

it('saves an existing invoice without reporting its own number as taken', function (): void {
    $invoice = Invoice::factory()->create(['discount' => null, 'discount_amount' => 0, 'paid_amount' => 0]);

    Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('still rejects an invoice number used by another invoice', function (): void {
    $other = Invoice::factory()->create();
    $invoice = Invoice::factory()->create(['discount' => null, 'discount_amount' => 0, 'paid_amount' => 0]);

    Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
        ->fillForm(['number' => $other->number])
        ->call('save')
        ->assertHasFormErrors(['number']);
});

it('revives a cancelled class booking when the member books the same slot again', function (): void {
    $schedule = ClassSchedule::factory()->create();
    $member = Member::factory()->create();
    $date = now()->next($schedule->day_of_week)->startOfDay();
    Subscription::factory()->create([
        'member_id' => $member->id,
        'start_date' => today()->toDateString(),
        'end_date' => today()->addMonth()->toDateString(),
        'status' => 'ongoing',
    ]);
    $service = app(ClassBookingService::class);

    $booking = $service->book($member, $schedule, $date);
    $service->cancel($booking);
    $again = $service->book($member, $schedule, $date);

    expect($again->id)->toBe($booking->id)
        ->and($again->status)->toBe(BookingStatus::Booked);

    $again->delete();

    expect($service->book($member, $schedule, $date)->trashed())->toBeFalse();
});

it('never reuses the employee code of a deleted staff profile', function (): void {
    StaffProfile::factory()->create();
    $deleted = StaffProfile::factory()->create();
    $deleted->delete();

    expect(StaffProfile::factory()->create()->employee_code)->not->toBe($deleted->employee_code);
});

it('reports a validation error instead of crashing when a deleted staff profile exists for the user', function (): void {
    $profile = StaffProfile::factory()->create();
    $profile->delete();
    StaffProfile::factory()->create();

    Livewire::test(ListStaffProfiles::class)
        ->callAction('create', ['user_id' => $profile->user_id, 'base_salary' => 3000, 'salary_type' => 'monthly'])
        ->assertHasActionErrors(['user_id']);
});

it('reports a validation error for a second attendance on the same day', function (bool $deleted): void {
    $attendance = Attendance::factory()->create(['date' => '2026-11-02']);

    if ($deleted) {
        $attendance->delete();
        Attendance::factory()->create(['date' => '2026-11-03']);
    }

    Livewire::test(ListAttendances::class)
        ->callAction('create', ['user_id' => $attendance->user_id, 'date' => '2026-11-02', 'method' => 'manual', 'status' => 'present'])
        ->assertHasActionErrors(['date']);
})->with(['existing' => false, 'deleted' => true]);

it('regenerates a deleted payroll period', function (): void {
    StaffProfile::factory()->create();
    $service = app(PayrollService::class);
    $period = $service->generatePeriod(10, 2026);
    $period->delete();

    $again = $service->generatePeriod(10, 2026, force: true);

    expect($again->id)->toBe($period->id)
        ->and($again->trashed())->toBeFalse()
        ->and($again->items)->toHaveCount(1);
});

it('revives a removed payroll item when payroll is generated again', function (): void {
    $profile = StaffProfile::factory()->create();
    $service = app(PayrollService::class);
    $period = $service->generatePeriod(10, 2026);
    PayrollItem::query()->where('user_id', $profile->user_id)->firstOrFail()->delete();

    $service->generatePeriod(10, 2026, force: true);

    expect($period->items()->count())->toBe(1);
});

it('does not reset an approved or paid payroll period from the list page', function (PayrollPeriodStatus $status): void {
    $approver = User::factory()->create();
    $period = PayrollPeriod::factory()->create(['month' => 10, 'year' => 2026, 'status' => $status, 'approved_by' => $approver->id]);
    PayrollItem::factory()->create(['period_id' => $period->id, 'status' => PayrollItemStatus::Approved]);

    Livewire::test(ListPayrollPeriods::class)->callAction('generate', ['month' => '10', 'year' => '2026']);

    expect($period->fresh()->status)->toBe($status)
        ->and($period->fresh()->approved_by)->toBe($approver->id);
})->with([PayrollPeriodStatus::Approved, PayrollPeriodStatus::Paid]);

it('rejects a second invoice for a subscription through the api', function (): void {
    $invoice = Invoice::factory()->create();

    $this->actingAs(adminPanelUser(), 'sanctum')
        ->postJson('/api/v1/invoices', [
            'subscription_id' => $invoice->subscription_id,
            'date' => now()->toDateString(),
            'subscription_fee' => 100,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('subscription_id');

    $invoice->delete();

    $this->postJson('/api/v1/invoices', [
        'subscription_id' => $invoice->subscription_id,
        'date' => now()->toDateString(),
        'subscription_fee' => 100,
    ])->assertUnprocessable()->assertJsonValidationErrors('subscription_id');
});
