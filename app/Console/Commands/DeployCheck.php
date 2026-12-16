<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class DeployCheck extends Command
{
    protected $signature = 'kings:deploy-check';

    protected $description = 'Check production configuration, database and Vercel readiness without changing data';

    protected int $failures = 0;

    protected int $warnings = 0;

    public function handle(): int
    {
        $this->line('Kings Enterprises deployment check');
        $this->newLine();

        $this->checkPhp();
        $this->checkApplicationKey();
        $this->checkEnvironment();
        $this->checkStorage();
        $this->checkDatabase();
        $this->checkVercel();
        $this->checkOptionalServices();

        $this->newLine();

        if ($this->failures > 0) {
            $this->error($this->failures.' check(s) failed'.($this->warnings > 0 ? ', '.$this->warnings.' warning(s).' : '.'));

            return self::FAILURE;
        }

        $this->info('All critical checks passed'.($this->warnings > 0 ? ' with '.$this->warnings.' warning(s).' : '.'));

        return self::SUCCESS;
    }

    protected function checkPhp(): void
    {
        if (version_compare(PHP_VERSION, '8.4.1', '>=')) {
            $this->pass('PHP version', PHP_VERSION);
        } else {
            $this->markFailed('PHP version', PHP_VERSION.' found; 8.4.1 or newer is required by the locked Symfony packages.');
        }

        $required = ['ctype', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pdo', 'session', 'tokenizer', 'xml'];
        $missing = array_values(array_filter($required, fn (string $extension) => ! extension_loaded($extension)));

        if ($missing === []) {
            $this->pass('PHP extensions', 'all required extensions are loaded');
        } else {
            $this->markFailed('PHP extensions', 'missing: '.implode(', ', $missing));
        }

        $driver = (string) config('database.default');
        $driverExtensions = [
            'pgsql' => 'pdo_pgsql',
            'mysql' => 'pdo_mysql',
            'mariadb' => 'pdo_mysql',
            'sqlite' => 'pdo_sqlite',
        ];

        if (isset($driverExtensions[$driver]) && ! extension_loaded($driverExtensions[$driver])) {
            $this->markFailed('Database extension', 'the '.$driverExtensions[$driver].' extension is needed for the '.$driver.' connection.');
        }
    }

    protected function checkApplicationKey(): void
    {
        $key = trim((string) config('app.key'), " \t\n\r\0\x0B\"'");

        if ($key === '') {
            $this->markFailed('APP_KEY', 'not set. Every web request fails with HTTP 500 until APP_KEY is configured.');

            return;
        }

        $valid = str_starts_with($key, 'base64:')
            ? (($decoded = base64_decode(substr($key, 7), true)) !== false && strlen($decoded) === 32)
            : strlen($key) === 32;

        if ($valid) {
            $this->pass('APP_KEY', 'set and valid for the application cipher');
        } else {
            $this->markFailed('APP_KEY', 'invalid format or length. Use the existing production key, or generate one with php artisan key:generate --show.');
        }
    }

    protected function checkEnvironment(): void
    {
        $environment = (string) config('app.env');
        $debug = (bool) config('app.debug');

        if ($environment === 'production') {
            $this->pass('APP_ENV', 'production');
        } else {
            $this->markWarning('APP_ENV', $environment.' (Vercel runs production; this is expected for local checks only)');
        }

        if ($debug && $environment === 'production') {
            $this->markFailed('APP_DEBUG', 'must be false in production.');
        } elseif ($debug) {
            $this->markWarning('APP_DEBUG', 'true (keep it false in production)');
        } else {
            $this->pass('APP_DEBUG', 'false');
        }

        $url = (string) config('app.url');

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->markFailed('APP_URL', 'not a valid URL: '.$url);
        } elseif ($environment === 'production' && ! str_starts_with($url, 'https://')) {
            $this->markWarning('APP_URL', $url.' does not use https://. Set APP_URL to the public https address.');
        } else {
            $this->pass('APP_URL', $url);
        }

        $session = (string) config('session.driver');

        if (in_array($session, ['cookie', 'array'], true)) {
            $this->pass('Session driver', $session);
        } else {
            $this->markWarning('Session driver', $session.' (Vercel uses cookie)');
        }
    }

    protected function checkStorage(): void
    {
        $compiled = (string) config('view.compiled');

        if ($compiled === '') {
            $this->markFailed('Compiled views', 'VIEW_COMPILED_PATH is empty.');
        } elseif (! is_dir($compiled) && ! @mkdir($compiled, 0777, true) && ! is_dir($compiled)) {
            $this->markFailed('Compiled views', 'cannot create '.$compiled);
        } elseif (! is_writable($compiled)) {
            $this->markFailed('Compiled views', $compiled.' is not writable.');
        } else {
            $this->pass('Compiled views', $compiled.' is writable');
        }

        $logChannel = (string) config('logging.default');

        if ($logChannel === 'stderr' || $logChannel === 'null') {
            $this->pass('Log channel', $logChannel);
        } else {
            $logPath = (string) config('logging.channels.single.path', storage_path('logs/laravel.log'));
            $logDirectory = dirname($logPath);

            if (! is_dir($logDirectory) || ! is_writable($logDirectory)) {
                $this->markFailed('Log directory', $logDirectory.' is not writable. Use LOG_CHANNEL=stderr on Vercel.');
            } else {
                $this->pass('Log directory', $logDirectory.' is writable');
            }
        }

        foreach ([
            'Package cache' => dirname(app()->getCachedPackagesPath()),
            'Services cache' => dirname(app()->getCachedServicesPath()),
        ] as $label => $directory) {
            if (! is_dir($directory) || ! is_writable($directory)) {
                $this->markFailed($label, $directory.' is not writable.');
            }
        }
    }

    protected function checkDatabase(): void
    {
        $driver = (string) config('database.default');
        $isVercel = $this->isVercel();

        if ($isVercel && $driver === 'sqlite') {
            $this->markFailed('Database', 'SQLite cannot persist on Vercel. Set DB_CONNECTION=pgsql and the Supabase database variables.');

            return;
        }

        try {
            DB::connection()->getPdo();
            $this->pass('Database connection', $driver);
        } catch (Throwable $error) {
            $this->markFailed('Database connection', $this->safeMessage($error));

            return;
        }

        $requiredTables = ['migrations', 'users', 'settings', 'services', 'gallery_items', 'company_products'];
        $missingTables = array_values(array_filter($requiredTables, fn (string $table) => ! Schema::hasTable($table)));

        if ($missingTables === []) {
            $this->pass('Database tables', 'all required tables are present');
        } else {
            $this->markFailed('Database tables', 'missing: '.implode(', ', $missingTables).'. Run php artisan migrate --force.');
        }
    }

    protected function checkVercel(): void
    {
        $path = base_path('vercel.json');

        if (! is_file($path)) {
            $this->markFailed('vercel.json', 'not found');

            return;
        }

        $config = json_decode((string) file_get_contents($path), true);

        if (! is_array($config)) {
            $this->markFailed('vercel.json', 'is not valid JSON');

            return;
        }

        $runtime = (string) ($config['functions']['api/index.php']['runtime'] ?? '');

        if (str_starts_with($runtime, 'vercel-php@')) {
            $this->pass('Vercel PHP runtime', $runtime);
        } else {
            $this->markFailed('Vercel PHP runtime', 'api/index.php must use a vercel-php runtime.');
        }

        if (($config['framework'] ?? null) === null && ($config['outputDirectory'] ?? null) === 'public') {
            $this->pass('Vercel build settings', 'framework null, output directory public');
        } else {
            $this->markFailed('Vercel build settings', 'set framework to null and outputDirectory to public.');
        }

        if (! $this->isVercel()) {
            $this->markWarning('Vercel runtime', 'not running on Vercel; runtime-specific checks were skipped');

            return;
        }

        foreach ([
            'Compiled view path' => (string) config('view.compiled'),
            'Config cache path' => app()->getCachedConfigPath(),
            'Route cache path' => app()->getCachedRoutesPath(),
            'Package cache path' => app()->getCachedPackagesPath(),
            'Services cache path' => app()->getCachedServicesPath(),
        ] as $label => $cachePath) {
            if (! str_starts_with($cachePath, '/tmp/')) {
                $this->markFailed($label, $cachePath.' must be under /tmp on Vercel.');
            }
        }

        if ((string) config('logging.default') === 'stderr') {
            $this->pass('Vercel logging', 'stderr');
        } else {
            $this->markFailed('Vercel logging', 'set LOG_CHANNEL=stderr.');
        }
    }

    protected function checkOptionalServices(): void
    {
        $supabase = filled(config('supabase.url')) && filled(config('supabase.service_key'));
        $email = filled(config('mail.resend.api_key'));
        $payments = filled(config('payments.phonepe.client_id')) || filled(config('payments.razorpay.key_id'));

        $this->line('  <comment>INFO</comment> Supabase Storage/Auth: '.($supabase ? 'configured' : 'off'));
        $this->line('  <comment>INFO</comment> Resend email: '.($email ? 'configured' : 'off (emails are logged only)'));
        $this->line('  <comment>INFO</comment> Online payments: '.($payments ? 'configured' : 'off (Cash on Delivery only)'));
    }

    protected function isVercel(): bool
    {
        return getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;
    }

    protected function pass(string $label, string $detail = ''): void
    {
        $this->line('  <info>PASS</info> '.$label.($detail !== '' ? ' — '.$detail : ''));
    }

    protected function markWarning(string $label, string $detail = ''): void
    {
        $this->warnings++;
        $this->line('  <comment>WARN</comment> '.$label.($detail !== '' ? ' — '.$detail : ''));
    }

    protected function markFailed(string $label, string $detail = ''): void
    {
        $this->failures++;
        $this->line('  <error>FAIL</error> '.$label.($detail !== '' ? ' — '.$detail : ''));
    }

    protected function safeMessage(Throwable $error): string
    {
        $message = $error->getMessage();
        $message = (string) preg_replace('/:\/\/([^:\/@\s]+):([^@\s]+)@/', '://$1:[hidden]@', $message);
        $message = (string) preg_replace('/\b(password|pwd|secret|token)=([^\s&;]+)/i', '$1=[hidden]', $message);

        return Str::limit($message, 220);
    }
}
