<?php

// Vercel serverless entry point. Laravel's real front controller is public/index.php.
// The deployment folder is read-only, so Laravel writes compiled views and
// caches to /tmp. Values already set in Vercel Project Settings are kept.

$setEnvironment = static function (string $name, string $value): void {
    if (getenv($name) !== false && getenv($name) !== '') {
        return;
    }

    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
};

$setEnvironment('APP_ENV', 'production');
$setEnvironment('APP_DEBUG', 'false');
$setEnvironment('APP_CONFIG_CACHE', '/tmp/config.php');
$setEnvironment('APP_EVENTS_CACHE', '/tmp/events.php');
$setEnvironment('APP_PACKAGES_CACHE', '/tmp/packages.php');
$setEnvironment('APP_ROUTES_CACHE', '/tmp/routes.php');
$setEnvironment('APP_SERVICES_CACHE', '/tmp/services.php');
$setEnvironment('VIEW_COMPILED_PATH', '/tmp/views');
$setEnvironment('CACHE_STORE', 'array');
$setEnvironment('SESSION_DRIVER', 'cookie');
$setEnvironment('QUEUE_CONNECTION', 'sync');
$setEnvironment('LOG_CHANNEL', 'stderr');

$viewCache = (string) (getenv('VIEW_COMPILED_PATH') ?: '/tmp/views');

if (! is_dir($viewCache)) {
    @mkdir($viewCache, 0777, true);
}

$configurationError = static function (string $message, string $log): never {
    error_log('Kings Enterprises startup error: '.$log);

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Service configuration error: '.$message."\n";

    exit(1);
};

$appKey = trim((string) (getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? $_SERVER['APP_KEY'] ?? '')));
$appKey = trim($appKey, "\"'");

if ($appKey === '') {
    $configurationError(
        'APP_KEY is not set.',
        'APP_KEY is not set. Add APP_KEY to Vercel Project Settings -> Environment Variables for Production and Preview, then redeploy.'
    );
}

$keyIsValid = str_starts_with($appKey, 'base64:')
    ? (($decoded = base64_decode(substr($appKey, 7), true)) !== false && strlen($decoded) === 32)
    : strlen($appKey) === 32;

if (! $keyIsValid) {
    $configurationError(
        'APP_KEY is invalid.',
        'APP_KEY is invalid. Use the existing production key, or run php artisan key:generate --show to make a valid key, then redeploy.'
    );
}

$isVercel = getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;

if ($isVercel) {
    $dbConnection = (string) (getenv('DB_CONNECTION') ?: 'sqlite');

    if ($dbConnection === 'sqlite') {
        $configurationError(
            'database is not configured.',
            'Database is not configured. SQLite cannot persist on Vercel. Set DB_CONNECTION=pgsql plus DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD and DB_SSLMODE in Vercel, then run php artisan migrate --force.'
        );
    }

    if (in_array($dbConnection, ['pgsql', 'mysql', 'mariadb', 'sqlsrv'], true)) {
        foreach (['DB_HOST', 'DB_DATABASE', 'DB_USERNAME'] as $variable) {
            $value = getenv($variable) ?: ($_ENV[$variable] ?? $_SERVER[$variable] ?? '');

            if ((string) $value === '') {
                $configurationError(
                    'database is not configured.',
                    "Database is not configured. Missing {$variable} in Vercel Environment Variables."
                );
            }
        }
    }
}

require __DIR__.'/../public/index.php';
