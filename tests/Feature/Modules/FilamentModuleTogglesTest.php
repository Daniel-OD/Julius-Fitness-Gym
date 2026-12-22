<?php

use App\Filament\Office\Pages\MyAttendance;
use App\Filament\Office\Pages\MyPayslips;
use App\Filament\Office\Pages\RequestLeave;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\LeaveCalendar;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\ClassBookings\ClassBookingResource;
use App\Filament\Resources\ClassSchedules\ClassScheduleResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\FollowUps\FollowUpResource;
use App\Filament\Resources\GymClasses\GymClassResource;
use App\Filament\Resources\Leaves\LeaveResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\MemberWorkoutPlans\MemberWorkoutPlanResource;
use App\Filament\Resources\NutritionPlans\NutritionPlanResource;
use App\Filament\Resources\PayrollPeriods\PayrollPeriodResource;
use App\Filament\Resources\ProductCategories\ProductCategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\StaffProfiles\StaffProfileResource;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Resources\WorkoutTemplates\WorkoutTemplateResource;
use App\Filament\Widgets\Shop\LowStockProductsWidget;
use App\Helpers\Helpers;
use App\Support\Modules;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

afterEach(fn () => Helpers::setTestSettingsOverride(null));

dataset('module resources', [
    'staff profiles' => ['hr', StaffProfileResource::class],
    'shifts' => ['hr', ShiftResource::class],
    'attendances' => ['hr', AttendanceResource::class],
    'leaves' => ['hr', LeaveResource::class],
    'payroll' => ['hr', PayrollPeriodResource::class],
    'sales' => ['shop', SaleResource::class],
    'products' => ['shop', ProductResource::class],
    'product categories' => ['shop', ProductCategoryResource::class],
    'stock movements' => ['shop', StockMovementResource::class],
    'exercises' => ['fitness', ExerciseResource::class],
    'workout templates' => ['fitness', WorkoutTemplateResource::class],
    'member workout plans' => ['fitness', MemberWorkoutPlanResource::class],
    'nutrition plans' => ['fitness', NutritionPlanResource::class],
    'gym classes' => ['classes', GymClassResource::class],
    'class schedules' => ['classes', ClassScheduleResource::class],
    'class bookings' => ['classes', ClassBookingResource::class],
    'enquiries' => ['leads', EnquiryResource::class],
    'follow ups' => ['leads', FollowUpResource::class],
]);

it('hides a module resource when its module is off', function (string $module, string $resource): void {
    setModules([$module => false]);
    actingAs(adminPanelUser());

    expect($resource::canAccess())->toBeFalse()
        ->and($resource::getNavigationItems())->toBe([]);

    get($resource::getUrl('index'))->assertNotFound();
})->with('module resources');

it('shows a module resource when its module is on', function (string $module, string $resource): void {
    setModules([$module => true]);
    actingAs(adminPanelUser());

    expect($resource::canAccess())->toBeTrue()
        ->and($resource::getNavigationItems())->not->toBe([]);

    get($resource::getUrl('index'))->assertOk();
})->with('module resources');

it('keeps core resources reachable with every module off', function (): void {
    setModules(array_fill_keys(Modules::KEYS, false));
    actingAs(adminPanelUser());

    get(MemberResource::getUrl('index'))->assertOk();
});

it('hides the leave calendar and the office staff pages when hr is off', function (): void {
    setModules(['hr' => false]);
    actingAs(adminPanelUser());

    expect(LeaveCalendar::canAccess())->toBeFalse();

    foreach ([MyAttendance::class, RequestLeave::class, MyPayslips::class] as $page) {
        expect($page::canAccess())->toBeFalse()
            ->and($page::getRouteMiddleware(Filament::getPanel('office')))->toContain('module:hr');
    }

    get(LeaveCalendar::getUrl())->assertNotFound();
});

it('shows the leave calendar when hr is on', function (): void {
    setModules(['hr' => true]);
    actingAs(adminPanelUser());

    expect(LeaveCalendar::canAccess())->toBeTrue();
    get(LeaveCalendar::getUrl())->assertOk();
});

it('hides the low stock widget when shop is off', function (): void {
    setModules(['shop' => false]);
    actingAs(adminPanelUser());
    expect(LowStockProductsWidget::canView())->toBeFalse();

    setModules(['shop' => true]);
    expect(LowStockProductsWidget::canView())->toBeTrue();
});

it('renders the admin dashboard without module links when everything is off', function (): void {
    setModules(array_fill_keys(Modules::KEYS, false));
    actingAs(adminPanelUser());

    get(Dashboard::getUrl())
        ->assertOk()
        ->assertDontSee(__('app.dashboard.quick_actions.new_sale'))
        ->assertDontSee(__('app.dashboard.quick_actions.new_lead'))
        ->assertDontSee('data-group-label="'.__('app.navigation.groups.hr').'"', false)
        ->assertDontSee('data-group-label="'.__('app.navigation.groups.classes').'"', false)
        ->assertDontSee(ExerciseResource::getUrl('index'))
        ->assertDontSee(SaleResource::getUrl('index'))
        ->assertDontSee(StaffProfileResource::getUrl('index'))
        ->assertSee('data-group-label="'.__('app.navigation.groups.memberships').'"', false);
});

it('blocks a page that was already open when its module is switched off', function (): void {
    setModules(['shop' => true]);
    actingAs(adminPanelUser());

    $html = get(SaleResource::getUrl('index'))->assertOk()->getContent();

    preg_match('/wire:snapshot="([^"]+)"[^>]*wire:effects="[^"]*"[^>]*wire:id="[^"]+"[^>]*>\s*(?:<!--.*?-->\s*)*<div[^>]*class="[^"]*fi-page/s', $html, $match);
    $snapshot = html_entity_decode($match[1] ?? '', ENT_QUOTES);
    expect(data_get(json_decode($snapshot, true), 'memo.name'))->toContain('ListSales');

    $refresh = fn () => $this->postJson(app('livewire')->getUpdateUri(), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => (object) [],
            'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
        ]],
    ], ['X-Livewire' => '1']);

    $refresh()->assertOk();

    setModules(['shop' => false]);

    // Filament re-checks canAccess() on every Livewire request, so a tab left
    // open before the switch cannot keep working.
    $refresh()->assertForbidden();
});
