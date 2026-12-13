<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('image_url')) {
    /**
     * Resolve a stored image path to a public URL.
     * Seeded demo images live in public/assets/images; uploads live on the public disk.
     */
    function image_url(?string $path, string $fallback = 'assets/images/atelier-workshop.jpg'): string
    {
        if (! $path) {
            return asset($fallback);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'assets/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('money_inr')) {
    /**
     * Format an amount in Indian Rupees with Indian digit grouping.
     */
    function money_inr(float|int|string|null $amount): string
    {
        $amount = (float) ($amount ?? 0);
        $negative = $amount < 0;
        $formatted = number_format(abs($amount), 2, '.', '');
        [$integer, $decimal] = explode('.', $formatted);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $rest = substr($integer, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $integer = $rest.','.$lastThree;
        }

        return ($negative ? '-' : '').'₹'.$integer.'.'.$decimal;
    }
}

if (! function_exists('money_plain')) {
    /**
     * Format an amount for PDF documents, where the rupee glyph may be missing.
     */
    function money_plain(float|int|string|null $amount): string
    {
        return 'INR '.number_format((float) ($amount ?? 0), 2, '.', ',');
    }
}

if (! function_exists('phone_tel')) {
    /**
     * Build a safe tel: link from a display phone number.
     */
    function phone_tel(string $phone): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
    }
}
