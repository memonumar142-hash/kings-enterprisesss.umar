#!/usr/bin/env bash
#
# Start the Kings Enterprises preview server.
# Safe to run more than once: it reuses a server that is already running.
#
#   bash preview.sh          # start on port 3000
#   PORT=8080 bash preview.sh
#
set -euo pipefail

cd "$(dirname "$0")"

PORT="${PORT:-3000}"
PHP_BIN="${PHP_BIN:-../.tools/php}"
URL="http://127.0.0.1:${PORT}/"

if [ ! -x "$PHP_BIN" ]; then
    PHP_BIN="$(command -v php || true)"
fi

if [ -z "$PHP_BIN" ]; then
    echo "PHP was not found. Set PHP_BIN to the php program." >&2
    exit 1
fi

mkdir -p storage/logs

if curl -fs -o /dev/null --max-time 3 "$URL"; then
    echo "Preview already running: $URL"
    exit 0
fi

# Keep the public address in step with the preview host, so assets load.
HOST="${PREVIEW_HOST:-$(sed -n 's#^APP_URL=https\{0,1\}://\([^/]*\).*#\1#p' .env | head -1)}"
if [ -n "$HOST" ] && ! grep -q "^APP_URL=https://${HOST}$" .env; then
    echo "Note: APP_URL is $(grep '^APP_URL=' .env | cut -d= -f2-) and the preview host is $HOST."
fi

nohup "$PHP_BIN" artisan serve --host=0.0.0.0 --port="$PORT" > storage/logs/preview.log 2>&1 &
echo "$!" > storage/logs/preview.pid

for _ in $(seq 1 30); do
    if curl -fs -o /dev/null --max-time 2 "$URL"; then
        echo "Preview started: $URL"
        exit 0
    fi
    sleep 1
done

echo "The preview did not start. The last log lines are:" >&2
tail -20 storage/logs/preview.log >&2
exit 1
