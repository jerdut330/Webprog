#!/bin/sh
# Runs each time Vercel starts a container for Offcut.
cd /var/www/html

# Optional setup straight from Vercel: create or update the tables in Supabase and,
# with OFFCUT_DEMO_DATA=true, seed the demo accounts and photos once. A database lock
# makes containers that start together take turns, and a failure here is only logged,
# so the web server below always starts.
if [ "$OFFCUT_MIGRATE_ON_START" = "true" ]; then
    php artisan offcut:deploy-setup || echo "offcut:deploy-setup failed, see the error above"
fi

# Cache config, routes and views now that Vercel's environment variables are present.
php artisan optimize || echo "php artisan optimize failed, running without caches"

exec frankenphp run --config /var/www/html/deploy/vercel/Caddyfile
