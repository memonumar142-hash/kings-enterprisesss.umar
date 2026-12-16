<?php

// Vercel serverless entry point. Laravel's real front controller is public/index.php.
// The deployment folder is read-only, so compiled Blade views go in /tmp.

$viewCache = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';

if (! is_dir($viewCache)) {
    @mkdir($viewCache, 0777, true);
}

require __DIR__.'/../public/index.php';
