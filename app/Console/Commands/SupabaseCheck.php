<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SupabaseCheck extends Command
{
    protected $signature = 'supabase:check';

    protected $description = 'Check the Supabase keys, storage bucket, auth endpoint and database';

    public function handle(): int
    {
        $url = rtrim((string) config('supabase.url'), '/');
        $anon = config('supabase.anon_key');
        $service = config('supabase.service_key');
        $bucket = config('supabase.bucket');
        $admin = config('supabase.admin_email');

        $this->line('Supabase URL   : '.($url ?: 'not set'));
        $this->line('Anon key       : '.($anon ? 'set' : 'not set'));
        $this->line('Service key    : '.($service ? 'set (server only)' : 'not set'));
        $this->line('Bucket         : '.($bucket ?: 'not set'));
        $this->line('Admin email    : '.($admin ?: 'not set'));
        $this->line('Database       : '.DB::connection()->getDriverName());
        $this->newLine();

        if (! $url || ! $service) {
            $this->warn('Supabase is off. The site keeps the local database and local pictures.');
            $this->line('Add SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY to switch it on.');

            return self::FAILURE;
        }

        $headers = ['Authorization' => 'Bearer '.$service, 'apikey' => $service];

        try {
            $bucketResponse = Http::withHeaders($headers)->timeout(20)->get($url.'/storage/v1/bucket/'.$bucket);
            $this->line('Storage bucket : '.($bucketResponse->successful() ? 'reachable' : 'not found ('.$bucketResponse->status().')'));
        } catch (\Throwable $error) {
            $this->error('Storage bucket : cannot reach Supabase ('.$error->getMessage().')');

            return self::FAILURE;
        }

        try {
            $authResponse = Http::timeout(20)->get($url.'/auth/v1/health');
            $this->line('Auth endpoint  : '.($authResponse->successful() ? 'reachable' : 'error ('.$authResponse->status().')'));
        } catch (\Throwable $error) {
            $this->line('Auth endpoint  : cannot reach Supabase');
        }

        $driver = DB::connection()->getDriverName();
        $this->line('Products table : '.(DB::getSchemaBuilder()->hasTable('company_products') ? 'present' : 'missing'));

        if ($driver !== 'pgsql') {
            $this->warn('The database is not Supabase Postgres yet. Set DB_CONNECTION=pgsql to keep products in Supabase.');
        }

        $this->newLine();
        $this->comment('Run php artisan migrate when the database is empty.');

        return self::SUCCESS;
    }
}
