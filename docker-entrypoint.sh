#!/bin/sh
set -e

# Laravel writes compiled views, sessions, cache and logs to these folders.
for dir in \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
do
    mkdir -p "$dir"

    if [ ! -w "$dir" ]; then
        echo "Kings Enterprises startup error: $dir is not writable. Fix its ownership for the container user (www-data)." >&2
        exit 1
    fi
done

if [ -z "${APP_KEY:-}" ]; then
    echo "Kings Enterprises startup error: APP_KEY is not set. Add APP_KEY in Render Environment Variables, then redeploy." >&2
    exit 1
fi

# Serve files from storage/app/public through public/storage.
php artisan storage:link --force >/dev/null

exec "$@"
