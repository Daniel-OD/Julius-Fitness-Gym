<?php

namespace App\Filament\Office\Pages;

use App\Enums\StockMovementType;
use App\Filament\Office\Actions\DeskActions;
use App\Helpers\Helpers;
use App\Models\Product;
use App\Services\Products\ProductSaleService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Selling products at the desk: scan or tap, choose cash or card, done.
 */
class SellProducts extends Page
{
    protected static ?string $panel = 'office';

    protected static ?string $slug = 'products';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected string $view = 'filament.office.pages.sell-products';

    /** @var array<int, int> product id => pieces */
    public array $cart = [];

    public string $code = '';

    public string $search = '';

    public string $paymentMethod = 'cash';

    /** Why the products leave without money; only used when paymentMethod is "free". */
    public string $reason = '';

    public string $note = '';

    #[\Override]
    public static function canAccess(): bool
    {
        return DeskActions::allowed();
    }

    #[\Override]
    public static function getNavigationLabel(): string
    {
        return __('app.products.sell');
    }

    #[\Override]
    public function getTitle(): string
    {
        return __('app.products.sell');
    }

    public function scan(?string $code = null): void
    {
        $code = trim($code ?? $this->code);
        $this->code = '';

        if ($code === '') {
            return;
        }

        $product = Product::query()->where('made_in_house', false)->where('barcode', $code)->first();

        if ($product === null) {
            Notification::make()->title(__('app.products.unknown_code', ['code' => $code]))->warning()->send();

            return;
        }

        $this->add($product->id);
    }

    public function add(int $productId): void
    {
        if (Product::query()->whereKey($productId)->exists()) {
            $this->cart[$productId] = min(($this->cart[$productId] ?? 0) + 1, 999);
        }
    }

    public function remove(int $productId): void
    {
        $quantity = ($this->cart[$productId] ?? 0) - 1;

        if ($quantity > 0) {
            $this->cart[$productId] = $quantity;
        } else {
            unset($this->cart[$productId]);
        }
    }

    public function sell(ProductSaleService $sales): void
    {
        abort_unless(DeskActions::allowed(), 403);

        if ($this->cart === []) {
            return;
        }

        $reason = StockMovementType::tryFrom($this->reason);

        if ($this->paymentMethod === 'free' && ! in_array($reason, StockMovementType::unpaid(), true)) {
            Notification::make()->title(__('app.products.choose_reason'))->warning()->send();

            return;
        }

        try {
            $quantities = array_map(intval(...), $this->cart);
            $sale = null;

            if ($this->paymentMethod === 'free') {
                $sales->giveAway($quantities, $reason, mb_substr(trim($this->note), 0, 255) ?: null);
            } else {
                $sale = $sales->sell($quantities, $this->paymentMethod);
            }
        } catch (InvalidArgumentException) {
            $this->cart = array_intersect_key($this->cart, array_flip(Product::query()->pluck('id')->all()));
            Notification::make()->title(__('app.products.changed'))->warning()->send();

            return;
        }

        $runningOut = Product::query()->runningOut()->whereKey(array_keys($this->cart))->get()
            ->map(fn (Product $product): string => __('app.products.left', ['name' => $product->name, 'stock' => $product->stock]))
            ->implode(', ');

        $this->reset('cart', 'code', 'search', 'paymentMethod', 'reason', 'note');

        Notification::make()
            ->title($sale === null
                ? __('app.products.given')
                : __('app.products.sold', ['total' => Helpers::formatCurrency((float) $sale->total)]))
            ->body($runningOut === '' ? null : __('app.products.running_out').': '.$runningOut)
            ->success()
            ->send();
    }

    /**
     * Drinks made at the gym first: they can only be picked from here.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return Product::query()
            ->when(trim($this->search) !== '', fn ($query) => $query->where('name', 'like', '%'.trim($this->search).'%'))
            ->orderByDesc('made_in_house')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, array{product: Product, quantity: int, amount: float}>
     */
    public function lines(): array
    {
        $products = Product::query()->whereKey(array_keys($this->cart))->get()->keyBy('id');
        $lines = [];

        foreach ($this->cart as $id => $quantity) {
            if ($product = $products->get($id)) {
                $lines[] = ['product' => $product, 'quantity' => $quantity, 'amount' => (float) $product->price * $quantity];
            }
        }

        return $lines;
    }
}
