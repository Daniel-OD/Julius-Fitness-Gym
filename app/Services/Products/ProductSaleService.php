<?php

namespace App\Services\Products;

use App\Models\Product;
use App\Models\ProductSale;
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

        $quantities = array_filter($quantities, fn (int $quantity): bool => $quantity > 0);

        return DB::transaction(function () use ($quantities, $paymentMethod): ProductSale {
            $products = Product::query()->whereKey(array_keys($quantities))->lockForUpdate()->get();

            if ($products->isEmpty() || $products->count() !== count($quantities)) {
                throw new InvalidArgumentException('A product in the cart is no longer sold.');
            }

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

                if (! $product->made_in_house) {
                    $product->decrement('stock', $quantities[$product->id]);
                }
            }

            return $sale;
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
                if ($item->product !== null && ! $item->product->made_in_house) {
                    $item->product->increment('stock', $item->quantity);
                }
            }

            $sale->update(['cancelled_at' => now()]);
        });
    }
}
