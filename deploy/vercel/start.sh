#!/bin/sh
# Runs each time Vercel starts a container for Offcut.
set -e
cd /var/www/html

# Optional setup straight from Vercel: create or update the tables in Supabase and,
# with OFFCUT_DEMO_DATA=true, seed the demo accounts and photos once. Both commands
# do nothing when there is nothing new, so they are safe on every start.
if [ "$OFFCUT_MIGRATE_ON_START" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

# Cache config, routes and views now that Vercel's environment variables are present.
# If caching fails the site still runs, only a little slower.
php artisan optimize || echo "php artisan optimize failed, running without caches"

exec frankenphp run --config /var/www/html/deploy/vercel/Caddyfile
