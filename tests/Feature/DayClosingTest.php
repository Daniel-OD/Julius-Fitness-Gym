<?php

use App\Enums\StockMovementType;
use App\Filament\Office\Pages\CloseDay;
use App\Filament\Resources\DayClosings\DayClosingResource;
use App\Filament\Resources\DayClosings\Pages\ListDayClosings;
use App\Models\DayClosing;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Closing\AccountantExport;
use App\Services\Closing\DayClosingService;
use App\Services\Closing\DayLedger;
use App\Services\Products\ProductSaleService;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function closingUser(string $role = 'employee'): User
{
    (new EmployeeRoleSeeder)->run();
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create(['name' => 'Recepția'])->assignRole($role);
    actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel($role === 'employee' ? 'office' : 'admin'));

    return $user;
}

/**
 * 100 lei cash for a subscription, 30 lei card for products and one cancelled cash sale.
 */
function dayWithMoney(): Invoice
{
    $invoice = Invoice::factory()->create(['subscription_fee' => 100, 'discount_amount' => 0, 'paid_amount' => 100, 'payment_method' => 'cash']);
    $product = Product::factory()->create(['price' => 15, 'stock' => 10]);
    $sales = app(ProductSaleService::class);
    $sales->sell([$product->id => 2], 'card');
    $sales->cancel($sales->sell([$product->id => 1], 'cash'));

    return $invoice;
}

it('adds up subscriptions, products and refunds by way of payment', function (): void {
    closingUser();
    $invoice = dayWithMoney();
    $invoice->transactions()->create(['type' => 'refund', 'amount' => 20, 'occurred_at' => now(), 'payment_method' => 'cash']);

    expect(app(DayLedger::class)->totals(today()->toDateString()))
        ->toBe(['cash' => 80.0, 'card' => 30.0, 'other' => 0.0]);
});

it('closes the day and keeps the differences as they are', function (): void {
    $employee = closingUser();
    dayWithMoney();

    Livewire::test(CloseDay::class)
        ->set('opening', '50')
        ->set('counted', '140,50')
        ->set('zTotal', '130')
        ->call('save')
        ->assertHasErrors('note')
        ->set('note', 'Lipsesc 9,50 lei')
        ->call('save')
        ->assertHasNoErrors();

    $closing = DayClosing::sole();

    expect($closing->cashDifference())->toBe(-9.5)
        ->and($closing->zDifference())->toBe(0.0)
        ->and($closing->created_by)->toBe($employee->id);
});

it('needs no note when everything matches and refuses what is not a number', function (): void {
    closingUser();
    dayWithMoney();

    Livewire::test(CloseDay::class)
        ->set('counted', 'o sută')
        ->set('zTotal', '130')
        ->call('save')
        ->assertHasErrors('counted')
        ->set('counted', '100')
        ->call('save')
        ->assertHasNoErrors();

    expect(DayClosing::sole()->note)->toBeNull();
});

it('keeps the first closing when a correction is saved', function (): void {
    closingUser();
    $service = app(DayClosingService::class);
    $date = today()->toDateString();
    $first = $service->close($date, 0, 0, 0, null);

    expect(fn () => $service->close($date, 0, 0, 0, null))->toThrow(InvalidArgumentException::class);

    $service->close($date, 0, 0, 0, 'Numărat din nou');
    $first->update(['counted_cash' => 999]);
    $first->delete();

    expect(DayClosing::count())->toBe(2)
        ->and($first->fresh()->counted_cash)->toBe(0.0)
        ->and(DayClosingResource::status($first))->toBe(__('app.closing.replaced'));
});

it('flags a closed day whose payments changed afterwards', function (): void {
    closingUser();
    $product = Product::factory()->create(['price' => 15]);
    $sale = app(ProductSaleService::class)->sell([$product->id => 1], 'cash');
    $closing = app(DayClosingService::class)->close(today()->toDateString(), 0, 15, 15, null);

    expect(DayClosingResource::status($closing))->toBeNull();

    app(ProductSaleService::class)->cancel($sale);

    expect(DayClosingResource::status($closing))->toBe(__('app.closing.changed'));
});

it('exports payments, deleted invoices, subscriptions without invoice and closings', function (): void {
    closingUser('super_admin');
    $invoice = dayWithMoney();
    $invoice->delete();
    Subscription::factory()->for(Member::factory()->create(['name' => '=Ana']))->create();
    app(DayClosingService::class)->close(today()->toDateString(), 0, 100, 130, null);

    $csv = app(AccountantExport::class)->csv(today()->toDateString(), today()->toDateString());

    expect($csv)->toContain(__('app.closing.invoice_deleted'))
        ->toContain(__('app.closing.kinds.cancelled_sale'))
        ->toContain(__('app.closing.kinds.uninvoiced'))
        ->toContain("'=Ana")
        ->toContain('100,00')
        ->toContain(__('app.closing.history'));

    Livewire::test(ListDayClosings::class)
        ->assertCanSeeTableRecords(DayClosing::all())
        ->callAction('export', ['from' => today()->toDateString(), 'to' => today()->toDateString()])
        ->assertFileDownloaded();
});

it('keeps the history away from employees', function (): void {
    closingUser();

    expect(DayClosingResource::canViewAny())->toBeFalse()
        ->and(CloseDay::canAccess())->toBeTrue();
});

it('shows what was given away, outside the takings, and exports the stock history', function (): void {
    closingUser();
    $product = Product::factory()->create(['name' => 'Apa plata', 'price' => 5, 'stock' => 10]);
    app(ProductSaleService::class)->giveAway([$product->id => 2], StockMovementType::Gift, 'pentru Ion');
    $today = today()->toDateString();

    expect(app(DayLedger::class)->totals($today))->toBe(['cash' => 0.0, 'card' => 0.0, 'other' => 0.0])
        ->and(app(DayLedger::class)->givenAway($today))->toBe(['2 × Apa plata ('.StockMovementType::Gift->getLabel().')'])
        ->and(app(AccountantExport::class)->csv($today, $today))->toContain(__('app.products.movements'))->toContain('pentru Ion');

    Livewire::test(CloseDay::class)->assertSee(__('app.closing.unpaid'))->assertSee('2 × Apa plata');
});

it('lists a gift subscription with its value and reason, outside the takings', function (): void {
    $admin = closingUser('super_admin');
    $gift = Subscription::factory()
        ->for(Member::factory()->create(['name' => 'Ion']))
        ->for(Plan::factory()->create(['name' => 'Lunar', 'amount' => 200]))
        ->create(['is_free' => true, 'free_reason' => 'premiu concurs']);
    $gift->delete();
    $today = today()->toDateString();
    $entries = app(DayLedger::class)->entries($today, $today);

    expect($entries->where('kind', 'uninvoiced'))->toBeEmpty()
        ->and($entries->sole()['amount'])->toBe(200.0)
        ->and($entries->sole()['user'])->toBe($admin->name)
        ->and($entries->sole()['note'])->toContain('premiu concurs')
        ->and(app(DayLedger::class)->totals($today))->toBe(['cash' => 0.0, 'card' => 0.0, 'other' => 0.0])
        ->and(app(DayLedger::class)->givenAway($today))->toBe(['Ion: Lunar ('.__('app.closing.kinds.gift').')']);
});
