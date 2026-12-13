<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Finds brand and collection image files that the shop owner places on disk.
 *
 * The site never invents a photograph. A picture is used only when the file
 * exists in public/, so an empty folder simply means "no picture yet".
 */
class CollectionMedia
{
    /** Brand logo that replaces the text monogram when present. */
    public const LOGO = 'assets/branding/kings-logo.png';

    /** Folder that holds one set of photographs of one company. */
    public const COMPANY_PHOTOS = 'assets/collections/%s/%s';

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public static function logoUrl(): ?string
    {
        return self::url(self::LOGO);
    }

    /**
     * The brand logo with its real size and a version stamp.
     * The version stamp changes when the file changes, so a new picture
     * shows at once and the browser does not keep an old copy.
     *
     * @return array{url: string, width: int|null, height: int|null, version: int, bytes: int}|null
     */
    public static function logo(): ?array
    {
        $path = public_path(self::LOGO);

        if (! is_file($path)) {
            return null;
        }

        $size = @getimagesize($path);

        return [
            'url' => asset(self::LOGO).'?v='.filemtime($path),
            'width' => $size[0] ?? null,
            'height' => $size[1] ?? null,
            'version' => (int) filemtime($path),
            'bytes' => (int) filesize($path),
        ];
    }

    /**
     * Model photographs for a company, in file-name order.
     *
     * @return array<int, array{url: string, file: string, alt: string, width: int|null, height: int|null}>
     */
    public static function modelPhotos(string $company): array
    {
        return self::photos($company, 'model');
    }

    /**
     * Winter collection photographs for a company, in file-name order.
     *
     * @return array<int, array{url: string, file: string, alt: string, width: int|null, height: int|null}>
     */
    public static function winterPhotos(string $company): array
    {
        return self::photos($company, 'winter');
    }

    /**
     * Photographs of one set for one company. The set is a folder name,
     * for example "model" or "winter".
     *
     * @return array<int, array{url: string, file: string, alt: string, width: int|null, height: int|null}>
     */
    public static function photos(string $company, string $set = 'model'): array
    {
        $relative = sprintf(self::COMPANY_PHOTOS, strtoupper($company), $set);
        $directory = public_path($relative);

        if (! is_dir($directory)) {
            return [];
        }

        $files = glob($directory.'/*') ?: [];
        $photos = [];

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (! in_array($extension, self::IMAGE_EXTENSIONS, true)) {
                continue;
            }

            $size = @getimagesize($file);

            $photos[basename($file)] = [
                'url' => self::url($relative.'/'.basename($file)),
                'file' => basename($file),
                'alt' => Str::headline(pathinfo($file, PATHINFO_FILENAME)),
                'width' => $size[0] ?? null,
                'height' => $size[1] ?? null,
            ];
        }

        ksort($photos, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values($photos);
    }

    /** Public URL for a file inside public/, or null when the file is absent. */
    public static function url(string $relativePath): ?string
    {
        $relativePath = ltrim($relativePath, '/');

        if ($relativePath === '' || ! is_file(public_path($relativePath))) {
            return null;
        }

        return asset($relativePath);
    }
}
