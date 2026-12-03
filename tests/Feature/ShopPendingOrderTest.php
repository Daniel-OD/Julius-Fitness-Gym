<?php

use App\Enums\SaleStatus;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Models\Member;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Shop\SaleService;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function stockedProduct(int $quantity): Product
{
    $product = Product::factory()->create(['price' => 10, 'track_stock' => true, 'is_active' => true]);
    StockLevel::query()->updateOrCreate(['product_id' => $product->id], ['quantity' => $quantity]);

    return $product->fresh();
}

function pendingOrder(Product $product, int $quantity): Sale
{
    return app(SaleService::class)->create([
        'member_id' => Member::factory()->create()->id,
        'status' => SaleStatus::Pending->value,
        'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
    ]);
}

function salesStaff(string ...$permissions): User
{
    $role = Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole($role);

    return $user;
}

it('keeps a member order pending whatever payment method is posted', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);
    $product = stockedProduct(3);

    $this->actingAs($member, 'member')
        ->withSession(['member_shop_cart' => [$product->id => 2]])
        ->post(route('member.shop.checkout'), ['payment_method' => 'online', 'status' => 'completed'])
        ->assertRedirect(route('member.shop.orders'))
        ->assertSessionHas('success', __('app.shop.order_placed'));

    expect(Sale::query()->sole()->status)->toBe(SaleStatus::Pending)
        ->and(StockMovement::query()->count())->toBe(0);

    $this->get(route('member.shop.orders'))
        ->assertOk()
        ->assertSee(__('app.member_ui.shop.awaiting_payment'))
        ->assertSee(__('app.member_ui.shop.pending_help'));
});

it('does not sell units reserved by a pending order', function (): void {
    $product = stockedProduct(3);
    pendingOrder($product, 2);

    expect(fn () => pendingOrder($product, 2))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(SaleService::class)->create(['items' => [['product_id' => $product->id, 'quantity' => 2]]]))
        ->toThrow(InvalidArgumentException::class)
        ->and(Sale::query()->count())->toBe(1);
});

it('adds up repeated lines of the same product when checking stock', function (): void {
    $product = stockedProduct(3);

    expect(fn () => app(SaleService::class)->create(['items' => [
        ['product_id' => $product->id, 'quantity' => 2],
        ['product_id' => $product->id, 'quantity' => 2],
    ]]))->toThrow(InvalidArgumentException::class);
});

it('releases the reservation when a pending order is cancelled', function (): void {
    $product = stockedProduct(3);
    $order = pendingOrder($product, 3);

    app(SaleService::class)->cancel($order);

    expect($product->fresh()->availableStock())->toBe(3)
        ->and($product->fresh()->currentStock())->toBe(3)
        ->and(StockMovement::query()->count())->toBe(0);
});

it('deducts stock once when a pending order is marked paid', function (): void {
    $product = stockedProduct(3);
    $order = pendingOrder($product, 2);
    $cashier = User::factory()->create();

    app(SaleService::class)->markPaid($order, $cashier, 'card');

    expect($order->fresh()->status)->toBe(SaleStatus::Completed)
        ->and($order->fresh()->user_id)->toBe($cashier->id)
        ->and($order->fresh()->payment_method)->toBe('card')
        ->and($product->fresh()->currentStock())->toBe(1)
        ->and($product->fresh()->availableStock())->toBe(1)
        ->and(fn () => app(SaleService::class)->markPaid($order))->toThrow(InvalidArgumentException::class)
        ->and(StockMovement::query()->count())->toBe(1);
});

it('cannot mark a cancelled order as paid', function (): void {
    $order = pendingOrder(stockedProduct(3), 1);
    app(SaleService::class)->cancel($order);

    expect(fn () => app(SaleService::class)->markPaid($order))->toThrow(InvalidArgumentException::class);
});

it('lets authorized staff mark an order paid from the admin list', function (): void {
    $product = stockedProduct(3);
    $order = pendingOrder($product, 1);

    $this->actingAs(salesStaff('ViewAny:Sale', 'View:Sale', 'Update:Sale'));

    Livewire::test(ListSales::class)
        ->callTableAction('markPaid', $order, ['payment_method' => 'cash'])
        ->assertHasNoTableActionErrors();

    expect($order->fresh()->status)->toBe(SaleStatus::Completed)
        ->and($product->fresh()->currentStock())->toBe(2);
});

it('hides mark paid from staff without update permission', function (): void {
    $order = pendingOrder(stockedProduct(3), 1);

    $this->actingAs(salesStaff('ViewAny:Sale', 'View:Sale'));

    Livewire::test(ListSales::class)->assertTableActionHidden('markPaid', $order);
});

it('links the shop orders from the member navigation', function (): void {
    $member = Member::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($member, 'member')
        ->get(route('member.shop.index'))
        ->assertOk()
        ->assertSee(route('member.shop.orders'), false)
        ->assertSee(__('app.member_ui.shop.my_orders'));
});
