<?php

namespace App\Services;

use App\Models\CompanyProduct;

/**
 * The cart lives in the Laravel session, so it follows the visitor from page
 * to page and survives a browser refresh. Only products with a real price can
 * enter the cart; unpriced items stay enquiry-only.
 */
class Cart
{
    public const SESSION_KEY = 'shop_cart';

    /** @return array<string, array{product_id: int, size: string|null, qty: int}> */
    public function raw(): array
    {
        return (array) session(self::SESSION_KEY, []);
    }

    /** Only quantities that can still be ordered are counted. */
    public function count(): int
    {
        return (int) array_sum(array_column($this->lines(), 'qty'));
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function add(CompanyProduct $product, ?string $size, int $quantity = 1): void
    {
        $size = $size !== null && $size !== '' ? $size : null;
        $key = $this->key($product->id, $size);
        $cart = $this->raw();
        $max = $this->maxQuantity($product);

        if ($max < 1) {
            return;
        }

        $cart[$key] = [
            'product_id' => $product->id,
            'size' => $size,
            'qty' => min($max, max(1, (int) ($cart[$key]['qty'] ?? 0) + $quantity)),
        ];

        session([self::SESSION_KEY => $cart]);
    }

    /** The most pieces a customer may order: the shop limit or the stock left. */
    public function maxQuantity(CompanyProduct $product): int
    {
        $max = (int) config('shop.max_quantity', 99);

        if ($product->tracksStock()) {
            $max = min($max, max(0, (int) $product->stock_quantity));
        }

        return $max;
    }

    public function update(string $key, int $quantity): void
    {
        $cart = $this->raw();

        if (! isset($cart[$key])) {
            return;
        }

        $product = CompanyProduct::find($cart[$key]['product_id'] ?? 0);
        $max = $product ? $this->maxQuantity($product) : 0;

        if ($quantity < 1 || $max < 1) {
            unset($cart[$key]);
        } else {
            $cart[$key]['qty'] = min($max, $quantity);
        }

        session([self::SESSION_KEY => $cart]);
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function key(int $productId, ?string $size): string
    {
        return $productId.':'.($size ?: '-');
    }

    /**
     * Cart lines with the live product record and the current server price.
     *
     * @return array<int, array{key: string, product: CompanyProduct, size: string|null, qty: int, max_qty: int, unit_price: float, line_total: float}>
     */
    public function lines(): array
    {
        $cart = $this->raw();

        if ($cart === []) {
            return [];
        }

        $products = CompanyProduct::query()
            ->whereIn('id', array_values(array_unique(array_column($cart, 'product_id'))))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($cart as $key => $row) {
            $product = $products->get($row['product_id'] ?? 0);

            // A product that was removed, hidden, made unavailable, lost its
            // price or sold out is quietly left out of the cart.
            if (! $product || ! $product->canBeOrdered()) {
                continue;
            }

            $max = $this->maxQuantity($product);
            $qty = min($max, max(1, (int) ($row['qty'] ?? 1)));
            $unit = (float) $product->price;

            $lines[] = [
                'key' => $key,
                'product' => $product,
                'size' => $row['size'] ?? null,
                'qty' => $qty,
                'max_qty' => $max,
                'unit_price' => $unit,
                'line_total' => round($unit * $qty, 2),
            ];
        }

        return $lines;
    }

    public function subtotal(): float
    {
        return round(array_sum(array_column($this->lines(), 'line_total')), 2);
    }
}
