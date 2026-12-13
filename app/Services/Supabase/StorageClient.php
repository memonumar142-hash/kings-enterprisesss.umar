<?php

namespace App\Services\Supabase;

use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores product photographs in Supabase Storage.
 *
 * Folder layout inside the bucket:
 *   kings-enterprises/{company}/products/...
 *   kings-enterprises/{company}/winter-collection/...
 *
 * The file name carries a hash of the picture, so the same picture uploaded
 * twice keeps one object instead of two.
 *
 * The client is used only when the URL and the service role key are set.
 * Without them the website keeps saving pictures on the local disk.
 */
class StorageClient
{
    public function __construct(
        protected ?string $url = null,
        protected ?string $serviceKey = null,
        protected ?string $bucket = null,
    ) {
        $this->url = rtrim($url ?: (string) config('supabase.url'), '/');
        $this->serviceKey = $serviceKey ?: config('supabase.service_key');
        $this->bucket = $bucket ?: config('supabase.bucket', 'kings-enterprises');
    }

    public static function make(): self
    {
        return new self();
    }

    public function enabled(): bool
    {
        return $this->url !== '' && filled($this->serviceKey);
    }

    /** Folder name for a company, for example indian-oil or hpcl. */
    public function companyFolder(string $companySlug): string
    {
        $configured = config('fuel_companies.companies.'.$companySlug.'.storage_folder');

        return $configured ?: Str::slug($companySlug);
    }

    /** products or winter-collection. */
    public function collectionFolder(string $collection): string
    {
        return $collection === 'winter' ? 'winter-collection' : 'products';
    }

    /** Object path inside the bucket for one upload. */
    public function pathFor(UploadedFile $file, string $companySlug, string $collection): string
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'uniform';
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $hash = substr(sha1_file($file->getRealPath()) ?: Str::random(20), 0, 12);

        return implode('/', [
            $this->companyFolder($companySlug),
            $this->collectionFolder($collection),
            $name.'-'.$hash.'.'.$extension,
        ]);
    }

    /** Upload one picture and return its public URL. */
    public function put(UploadedFile $file, string $path): string
    {
        $this->guard();

        $response = $this->request()->withBody(
            (string) file_get_contents($file->getRealPath()),
            $file->getMimeType() ?: 'application/octet-stream'
        )->post($this->objectEndpoint($path));

        if (! $this->isSuccess($response)) {
            throw new RuntimeException('Supabase Storage refused the upload ('.$response->status().').');
        }

        return $this->publicUrl($path);
    }

    /** Remove one picture. Accepts a public URL or an object path. */
    public function forget(?string $urlOrPath): bool
    {
        if (! $urlOrPath || ! $this->enabled()) {
            return false;
        }

        $path = $this->pathFromUrl($urlOrPath);

        if (! $path) {
            return false;
        }

        $response = $this->request()->delete($this->objectEndpoint($path));

        return $this->isSuccess($response);
    }

    public function publicUrl(string $path): string
    {
        return $this->url.'/storage/v1/object/public/'.$this->bucket.'/'.ltrim($path, '/');
    }

    /** True when the URL points into this bucket. */
    public function ownsUrl(string $url): bool
    {
        return $this->pathFromUrl($url) !== null;
    }

    public function pathFromUrl(string $url): ?string
    {
        $prefix = $this->url.'/storage/v1/object/public/'.$this->bucket.'/';

        if (! str_starts_with($url, $prefix)) {
            return null;
        }

        return ltrim(Str::after($url, $prefix), '/');
    }

    protected function objectEndpoint(string $path): string
    {
        return $this->url.'/storage/v1/object/'.$this->bucket.'/'.ltrim($path, '/');
    }

    protected function request()
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer '.$this->serviceKey,
            'apikey' => $this->serviceKey,
            'x-upsert' => 'true',
        ])->timeout(60);
    }

    /** A repeated upload of the same picture returns 409; that is not a failure. */
    protected function isSuccess(Response $response): bool
    {
        return $response->successful() || $response->status() === 409;
    }

    protected function guard(): void
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Supabase Storage is not configured.');
        }
    }
}
