#!/bin/sh
# Container start-up: prepare .env, wait for the database, migrate, seed demo data once, then serve.
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

# Generate an APP_KEY only if none was supplied (env var or .env).
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

# The database may need a few seconds to accept connections.
i=0
until php artisan migrate --force; do
    i=$((i+1))
    [ "$i" -ge 30 ] && { echo "Database not reachable, giving up."; exit 1; }
    echo "Waiting for database ($i/30)..."
    sleep 3
done

# Demo data only on an empty database (set DEMO_SEED=false to disable).
if [ "${DEMO_SEED:-true}" = "true" ]; then
    php artisan cargotrace:seed-if-empty
fi

php artisan config:cache >/dev/null 2>&1 || true
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
