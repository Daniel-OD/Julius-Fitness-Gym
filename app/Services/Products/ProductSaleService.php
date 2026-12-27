<?php

namespace App\Services\Products;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductSale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductSaleService
{
    /**
     * Record a sale and take the pieces out of stock. Prices come from the products,
     * never from the screen. Stock may go below zero: the product is in the customer's
     * hand, so a wrong count must not stop the sale.
     *
     * @param  array<int, int>  $quantities  product id => pieces
     */
    public function sell(array $quantities, string $paymentMethod): ProductSale
    {
        if (! in_array($paymentMethod, ['cash', 'card'], true)) {
            throw new InvalidArgumentException('Unknown payment method.');
        }

        return DB::transaction(function () use ($quantities, $paymentMethod): ProductSale {
            $products = $this->lockedProducts($quantities);

            $sale = ProductSale::create([
                'total' => $products->sum(fn (Product $product): float => round((float) $product->price * $quantities[$product->id], 2)),
                'payment_method' => $paymentMethod,
                'created_by' => auth()->id(),
            ]);

            foreach ($products as $product) {
                $sale->items()->create([
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantities[$product->id],
                ]);

                $product->moveStock(StockMovementType::Sale, -$quantities[$product->id], saleId: $sale->id);
            }

            return $sale;
        });
    }

    /**
     * Take products out without money: a gift, staff consumption or expired goods.
     * Not a sale, so it never shows up in the takings.
     *
     * @param  array<int, int>  $quantities  product id => pieces
     */
    public function giveAway(array $quantities, StockMovementType $reason, ?string $note = null): void
    {
        if (! in_array($reason, StockMovementType::unpaid(), true)) {
            throw new InvalidArgumentException('Unknown reason.');
        }

        DB::transaction(function () use ($quantities, $reason, $note): void {
            foreach ($this->lockedProducts($quantities) as $product) {
                $product->moveStock($reason, -$quantities[$product->id], $note);
            }
        });
    }

    /**
     * Undo a sale recorded by mistake and put the pieces back.
     */
    public function cancel(ProductSale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $sale = ProductSale::query()->lockForUpdate()->findOrFail($sale->id);

            if ($sale->cancelled_at !== null) {
                return;
            }

            foreach ($sale->items()->with('product')->get() as $item) {
                $item->product?->moveStock(StockMovementType::SaleCancelled, $item->quantity, saleId: $sale->id);
            }

            $sale->update(['cancelled_at' => now()]);
        });
    }

    /**
     * @param  array<int, int>  $quantities
     * @return Collection<int, Product>
     */
    private function lockedProducts(array $quantities): Collection
    {
        $products = Product::query()->whereKey(array_keys($quantities))->lockForUpdate()->get();

        if ($products->isEmpty() || $products->count() !== count($quantities) || min($quantities) < 1) {
            throw new InvalidArgumentException('A product in the cart is no longer sold.');
        }

        return $products;
    }
}
