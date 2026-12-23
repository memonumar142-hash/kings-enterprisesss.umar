#!/usr/bin/env bash
# Runs once after the first Render deploy to create the database tables.
set -euo pipefail

php artisan migrate --force
