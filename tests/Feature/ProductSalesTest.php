<?php

use App\Filament\Office\Pages\SellProducts;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Resources\ProductSales\Pages\ListProductSales;
use App\Filament\Widgets\Office\OfficeQuickActionsWidget;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\User;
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
