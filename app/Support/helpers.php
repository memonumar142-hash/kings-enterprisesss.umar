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

if (! function_exists('pdf_image_data_uri')) {
    /**
     * Embed a local product photo in a PDF as a data URI. Remote URLs are
     * skipped because Dompdf remote loading is disabled. WebP is converted
     * to JPEG when GD supports it.
     */
    function pdf_image_data_uri(?string $path): ?string
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        $file = str_starts_with($path, 'assets/')
            ? public_path($path)
            : Storage::disk('public')->path($path);

        if (! is_file($file) || filesize($file) > 4 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesize($file);

        if (! $info || empty($info['mime'])) {
            return null;
        }

        $mime = $info['mime'];

        if ($mime === 'image/webp') {
            if (! function_exists('imagecreatefromwebp') || ! function_exists('imagejpeg')) {
                return null;
            }

            $image = @imagecreatefromwebp($file);

            if (! $image) {
                return null;
            }

            ob_start();
            imagejpeg($image, null, 82);
            $data = ob_get_clean();
            imagedestroy($image);

            return $data ? 'data:image/jpeg;base64,'.base64_encode($data) : null;
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
            return null;
        }

        $data = file_get_contents($file);

        return $data === false ? null : 'data:'.$mime.';base64,'.base64_encode($data);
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
