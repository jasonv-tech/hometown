#!/bin/sh
# Caches the configuration once the environment is in place, then runs the container's command.
set -e
cd /var/www/html
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is empty. Run: docker compose run --rm app php artisan key:generate --show, and put it in .env." >&2
fi
php artisan config:cache >/dev/null
php artisan route:cache >/dev/null
exec "$@"
