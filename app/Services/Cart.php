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

    public function count(): int
    {
        return (int) array_sum(array_map(fn ($row) => (int) ($row['qty'] ?? 0), $this->raw()));
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function add(int $productId, ?string $size, int $quantity = 1): void
    {
        $size = $size !== null && $size !== '' ? $size : null;
        $key = $this->key($productId, $size);
        $cart = $this->raw();
        $max = (int) config('shop.max_quantity', 99);

        $cart[$key] = [
            'product_id' => $productId,
            'size' => $size,
            'qty' => min($max, max(1, (int) ($cart[$key]['qty'] ?? 0) + $quantity)),
        ];

        session([self::SESSION_KEY => $cart]);
    }

    public function update(string $key, int $quantity): void
    {
        $cart = $this->raw();

        if (! isset($cart[$key])) {
            return;
        }

        if ($quantity < 1) {
            unset($cart[$key]);
        } else {
            $cart[$key]['qty'] = min((int) config('shop.max_quantity', 99), $quantity);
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
     * @return array<int, array{key: string, product: CompanyProduct, size: string|null, qty: int, unit_price: float, line_total: float}>
     */
    public function lines(): array
    {
        $cart = $this->raw();

        if ($cart === []) {
            return [];
        }

        $products = CompanyProduct::query()
            ->active()
            ->whereIn('id', array_values(array_unique(array_column($cart, 'product_id'))))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($cart as $key => $row) {
            $product = $products->get($row['product_id'] ?? 0);

            if (! $product || ! $product->hasPrice()) {
                continue;
            }

            $qty = min((int) config('shop.max_quantity', 99), max(1, (int) ($row['qty'] ?? 1)));
            $unit = (float) $product->price;

            $lines[] = [
                'key' => $key,
                'product' => $product,
                'size' => $row['size'] ?? null,
                'qty' => $qty,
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
