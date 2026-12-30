<?php

use App\Enums\StockMovementType;
use App\Filament\Office\Pages\SellProducts;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Resources\ProductSales\Pages\ListProductSales;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Widgets\Office\OfficeQuickActionsWidget;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Products\ProductSaleService;
use Database\Seeders\EmployeeRoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

function productSeller(): User
{
    (new EmployeeRoleSeeder)->run();
    $user = User::factory()->create()->assignRole('employee');
    actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('office'));

    return $user;
}

function productAdmin(): User
{
    $user = User::factory()->create()->assignRole(Role::findOrCreate('super_admin', 'web'));
    actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    return $user;
}

it('sells a scanned product and a drink, taking only the scanned one out of stock', function (): void {
    $employee = productSeller();
    $water = Product::factory()->create(['barcode' => '5941234567890', 'price' => 4, 'stock' => 5]);
    $shake = Product::factory()->madeInHouse()->create(['price' => 15]);

    Livewire::test(SellProducts::class)
        ->call('scan', '5941234567890')
        ->set('code', '5941234567890')
        ->call('scan')
        ->call('add', $shake->id)
        ->set('paymentMethod', 'card')
        ->call('sell')
        ->assertSet('cart', [])
        ->assertSet('paymentMethod', 'cash');

    $sale = ProductSale::sole();

    expect((float) $sale->total)->toBe(23.0)
        ->and($sale->payment_method)->toBe('card')
        ->and($sale->created_by)->toBe($employee->id)
        ->and($water->refresh()->stock)->toBe(3)
        ->and($water->isRunningOut())->toBeTrue()
        ->and($shake->refresh()->stock)->toBe(0)
        ->and((float) ProductSale::query()->today()->sum('total'))->toBe(23.0);
});

it('ignores unknown codes, lowers the quantity and sells nothing from an empty cart', function (): void {
    productSeller();
    $water = Product::factory()->create();

    Livewire::test(SellProducts::class)
        ->call('scan', '0000000000000')
        ->assertNotified()
        ->assertSet('cart', [])
        ->call('add', $water->id)
        ->call('remove', $water->id)
        ->call('sell');

    expect(ProductSale::count())->toBe(0);
});

it('drops a removed product from the cart instead of selling it', function (): void {
    productSeller();
    $water = Product::factory()->create();
    $page = Livewire::test(SellProducts::class)->call('add', $water->id);
    $water->delete();

    $page->call('sell')->assertSet('cart', []);

    expect(ProductSale::count())->toBe(0);
});

it('shows the sell screen to desk staff and links it from reception', function (): void {
    productSeller();
    Product::factory()->create(['name' => 'Apă plată']);

    get('/office/products')->assertOk()->assertSee('Apă plată')->assertSee('barcode-scanner-labels');
    Livewire::test(OfficeQuickActionsWidget::class)->assertSee('/office/products');
});

it('keeps employees without desk sales and out of product management', function (): void {
    productSeller();

    get('/admin/products')->assertForbidden();
    get('/admin/product-sales')->assertForbidden();
    get('/admin/stock-movements')->assertForbidden();

    Role::findByName('employee')->revokePermissionTo('Use:DeskSales');
    get('/office/products')->assertForbidden();
});

it('lets the administrator add a drink and a packaged product and receive stock', function (): void {
    productAdmin();

    Livewire::test(ManageProducts::class)
        ->callAction('create', ['name' => 'Cafea', 'price' => 6, 'made_in_house' => true])
        ->assertHasNoFormErrors()
        ->callAction('create', ['name' => 'Apă', 'price' => 4, 'barcode' => '5941111111111', 'stock' => 2])
        ->assertHasNoFormErrors()
        ->callAction('create', ['name' => 'Altă apă', 'price' => 4, 'barcode' => '5941111111111'])
        ->assertHasFormErrors(['barcode']);

    $water = Product::query()->where('barcode', '5941111111111')->sole();

    Livewire::test(ManageProducts::class)
        ->callAction('receiveStock', ['product_id' => $water->id, 'quantity' => 24])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('addStock')->table($water), ['quantity' => 1])
        ->assertHasNoFormErrors();

    expect($water->refresh()->stock)->toBe(27)
        ->and(Product::query()->where('name', 'Cafea')->sole()->made_in_house)->toBeTrue();

    get('/admin/products')->assertOk()->assertSee('Cafea');
});

it('cancels a sale once, putting the pieces back', function (): void {
    productSeller();
    $water = Product::factory()->create(['stock' => 10]);
    Livewire::test(SellProducts::class)->call('add', $water->id)->call('sell');

    productAdmin();
    $sale = ProductSale::sole();

    Livewire::test(ListProductSales::class)
        ->assertCanSeeTableRecords([$sale])
        ->callAction(TestAction::make('cancelSale')->table($sale))
        ->assertActionHidden(TestAction::make('cancelSale')->table($sale));

    expect($water->refresh()->stock)->toBe(10)
        ->and(ProductSale::query()->today()->count())->toBe(0);
});

it('gives products for free with a reason, without counting money', function (): void {
    $employee = productSeller();
    $water = Product::factory()->create(['stock' => 10]);
    $coffee = Product::factory()->madeInHouse()->create();

    Livewire::test(SellProducts::class)
        ->call('add', $water->id)
        ->call('add', $coffee->id)
        ->set('paymentMethod', 'free')
        ->call('sell')
        ->assertNotified()
        ->assertSet('paymentMethod', 'free')
        ->set('reason', 'sale')
        ->call('sell')
        ->set('reason', 'gift')
        ->set('note', 'Concurs')
        ->call('sell')
        ->assertSet('cart', []);

    expect(ProductSale::count())->toBe(0)
        ->and($water->refresh()->stock)->toBe(9)
        ->and(StockMovement::count())->toBe(2);

    $movement = StockMovement::query()->where('product_id', $water->id)->sole();

    expect($movement->type)->toBe(StockMovementType::Gift)
        ->and($movement->quantity)->toBe(-1)
        ->and($movement->stock_after)->toBe(9)
        ->and($movement->note)->toBe('Concurs')
        ->and($movement->created_by)->toBe($employee->id);
});

it('keeps a trace of opening stock, deliveries, corrections, sales and cancellations', function (): void {
    productAdmin();

    Livewire::test(ManageProducts::class)
        ->callAction('create', ['name' => 'Baton', 'price' => 9, 'stock' => 5]);
    $bar = Product::sole();

    Livewire::test(ManageProducts::class)
        ->callAction(TestAction::make('addStock')->table($bar), ['quantity' => 10, 'note' => 'Factura 12'])
        ->callAction(TestAction::make('correctStock')->table($bar), ['stock' => 14])
        ->assertHasFormErrors(['note'])
        ->setActionData(['note' => 'Numărat'])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('edit')->table($bar), ['name' => 'Baton mare', 'price' => 10]);

    $sales = app(ProductSaleService::class);
    $sales->cancel($sales->sell([$bar->id => 2], 'cash'));

    expect($bar->refresh()->stock)->toBe(14)
        ->and(StockMovement::query()->orderBy('id')->get()->map(fn (StockMovement $m): array => [$m->type->value, $m->quantity, $m->stock_after])->all())
        ->toBe([['initial', 5, 5], ['delivery', 10, 15], ['correction', -1, 14], ['sale', -2, 12], ['sale_cancelled', 2, 14]]);

    Livewire::test(ListStockMovements::class)
        ->assertCanSeeTableRecords(StockMovement::all())
        ->filterTable('period', ['from' => today()->addDay()->toDateString()])
        ->assertCountTableRecords(0);
});

it('adds the first product straight from the delivery form', function (): void {
    productAdmin();

    Livewire::test(ManageProducts::class)
        ->callAction('receiveStock', ['barcode' => '5940000000001', 'name' => 'Apă', 'price' => 4, 'quantity' => 24])
        ->assertHasNoFormErrors();

    $water = Product::sole();

    expect($water->barcode)->toBe('5940000000001')
        ->and($water->stock)->toBe(24)
        ->and(StockMovement::sole()->type)->toBe(StockMovementType::Delivery);
});

it('picks a known code, and offers a new product for an unknown one', function (): void {
    productAdmin();
    $water = Product::factory()->create(['barcode' => '5940000000001', 'stock' => 1]);

    Livewire::test(ManageProducts::class)
        ->mountAction('receiveStock')
        ->setActionData(['barcode' => '5940000000001'])
        ->assertActionDataSet(['product_id' => $water->id])
        ->setActionData(['barcode' => '5940000000002'])
        ->assertActionDataSet(['product_id' => 'new'])
        ->setActionData(['name' => 'Baton', 'price' => 9, 'quantity' => 5])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Product::query()->where('barcode', '5940000000002')->sole()->stock)->toBe(5)
        ->and($water->refresh()->stock)->toBe(1);
});
