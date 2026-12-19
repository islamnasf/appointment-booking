#!/bin/bash
set -e

# Render assigns the port at runtime.
if [ -n "$PORT" ]; then
    sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

php artisan config:clear
php artisan route:clear
php artisan view:clear

# Bring the database up to date on every deploy.
php artisan migrate --force

# The public demo ships with sample services and bookings.
# The seeder is idempotent, so this is safe on every deploy.
if [ "${SEED_DEMO_DATA:-true}" = "true" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
