<?php

namespace App\Services\Shop;

use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Billing\PaymentMethod;
use App\Support\Data;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Handles sale creation, stock validation, and stock deductions.
 */
final class SaleService
{
    /**
     * @param  array{
     *   member_id?: int|null,
     *   payment_method?: string|null,
     *   note?: string|null,
     *   status?: string|null,
     *   items: list<array{product_id: int, quantity: int}>
     * }  $data
     */
    public function create(array $data, ?User $cashier = null): Sale
    {
        return DB::transaction(function () use ($data, $cashier): Sale {
            $items = collect($data['items']);

            if ($items->isEmpty()) {
                throw new InvalidArgumentException(__('app.shop.errors.no_items'));
            }

            $products = $this->loadProducts($items);
            $this->validateStock($items, $products);

            $sale = Sale::query()->create([
                'member_id' => $data['member_id'] ?? null,
                'user_id' => $cashier?->id,
                'payment_method' => PaymentMethod::normalize($data['payment_method'] ?? 'cash'),
                'status' => SaleStatus::Pending,
                'note' => Data::nullableString($data['note'] ?? null),
                'total' => 0,
            ]);

            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $quantity = max(1, (int) $item['quantity']);
                /** @var Product $product */
                $product = $products->get($productId);
                $unitPrice = (float) $product->price;
                $subtotal = round($unitPrice * $quantity, 2);

                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $sale->update(['total' => round($total, 2)]);

            $targetStatus = SaleStatus::tryFrom(Data::string($data['status'] ?? SaleStatus::Completed->value))
                ?? SaleStatus::Completed;

            if ($targetStatus === SaleStatus::Completed) {
                $sale->update(['status' => SaleStatus::Completed]);
            }

            return $sale->fresh(['items.product', 'member', 'cashier']);
        });
    }

    /**
     * Cancelling a pending order releases its reservation; cancelling a
     * completed sale returns the goods to stock.
     */
    public function cancel(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale): Sale {
            $locked = Sale::query()->lockForUpdate()->findOrFail($sale->getKey());

            if ($locked->status === SaleStatus::Cancelled) {
                return $locked;
            }

            if ($locked->status === SaleStatus::Completed) {
                $this->restoreStockForCancelledSale($locked);
            }

            $locked->update(['status' => SaleStatus::Cancelled]);
            $sale->setRawAttributes($locked->getAttributes(), sync: true);

            return $locked;
        });
    }

    /**
     * Complete a pending order once payment has been taken at the desk.
     */
    public function markPaid(Sale $sale, ?User $cashier = null, string $paymentMethod = 'cash'): Sale
    {
        return DB::transaction(function () use ($sale, $cashier, $paymentMethod): Sale {
            $locked = Sale::query()->lockForUpdate()->findOrFail($sale->getKey());

            if ($locked->status !== SaleStatus::Pending) {
                throw new InvalidArgumentException(__('app.shop.errors.not_pending'));
            }

            $items = $locked->items()->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException(__('app.shop.errors.no_items'));
            }

            $quantities = $items->groupBy('product_id')->map(fn (Collection $lines): int => (int) $lines->sum('quantity'));
            $products = Product::query()->whereKey($quantities->keys()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $products->load('stockLevel');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product instanceof Product) {
                    throw new InvalidArgumentException(__('app.shop.errors.invalid_products'));
                }

                // Physical stock: this order's own reservation must not count against it.
                if ($product->track_stock && $product->currentStock() < $quantity) {
                    throw new InvalidArgumentException(__('app.shop.errors.insufficient_stock', [
                        'product' => $product->name,
                        'available' => $product->currentStock(),
                    ]));
                }
            }

            $locked->update([
                'status' => SaleStatus::Completed,
                'payment_method' => PaymentMethod::normalize($paymentMethod),
                'user_id' => $cashier->id ?? $locked->user_id,
            ]);

            return $locked->fresh(['items.product', 'member', 'cashier']);
        });
    }

    /**
     * Load the sold products, locking their rows until the surrounding
     * transaction ends so concurrent checkouts cannot sell the same units.
     *
     * @param  Collection<int, array{product_id: int, quantity: int}>  $items
     * @return Collection<int, Product>
     */
    private function loadProducts(Collection $items): Collection
    {
        $ids = $items->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->values();

        $products = Product::query()
            ->with('stockLevel')
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $ids->count()) {
            throw new InvalidArgumentException(__('app.shop.errors.invalid_products'));
        }

        return $products;
    }

    /**
     * @param  Collection<int, array{product_id: int, quantity: int}>  $items
     * @param  Collection<int, Product>  $products
     */
    public function validateStock(Collection $items, Collection $products): void
    {
        $quantities = $items
            ->groupBy(fn (array $item): int => (int) $item['product_id'])
            ->map(fn (Collection $lines): int => (int) $lines->sum(fn (array $item): int => max(1, (int) $item['quantity'])));

        foreach ($quantities as $productId => $quantity) {
            /** @var Product|null $product */
            $product = $products->get($productId);

            if (! $product instanceof Product) {
                throw new InvalidArgumentException(__('app.shop.errors.invalid_products'));
            }

            if (! $product->track_stock) {
                continue;
            }

            $available = $product->availableStock();

            if ($available < $quantity) {
                throw new InvalidArgumentException(__('app.shop.errors.insufficient_stock', [
                    'product' => $product->name,
                    'available' => $available,
                ]));
            }
        }
    }

    private function restoreStockForCancelledSale(Sale $sale): void
    {
        $sale->loadMissing('items.product');

        foreach ($sale->items as $item) {
            if (! $item->product?->track_stock) {
                continue;
            }

            StockMovement::query()->create([
                'product_id' => $item->product_id,
                'type' => StockMovementType::In,
                'quantity' => $item->quantity,
                'reference_type' => Sale::class,
                'reference_id' => $sale->id,
                'note' => __('app.shop.notes.sale_cancelled_restore'),
                'created_by' => auth()->id(),
            ]);
        }
    }
}
