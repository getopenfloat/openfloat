#!/usr/bin/env bash
# -------------------------------------------------------------------
# docker_run.sh — Entrypoint script for LBAW Laravel + Nginx container
#
# This script builds Laravel's caches from the configuration in the
# image, gives the web server write access to the runtime folders,
# and starts PHP-FPM and the scheduler (background) and Nginx (foreground).
# -------------------------------------------------------------------
set -euo pipefail

cd /var/www

# Build Laravel's caches for production
# "optimize" runs config:cache, route:cache, event:cache and view:cache.
# Each of these deletes its old cache before building a new one, so a
# cache compiled from a local .env is never used.
# Configuration changes only take effect when the container restarts.
php artisan optimize

# Ensure public storage symlink exists so uploaded files (e.g. profile pictures) are served
mkdir -p storage/app/public
if [ ! -L public/storage ]; then
    php artisan storage:link
fi

# Give the web server ownership of the runtime folders
# The artisan commands above run as root, but PHP-FPM runs as www-data
# and needs to write to storage (logs, sessions, cache).
chown -R www-data:www-data storage bootstrap/cache

# Start PHP-FPM in background
php-fpm -D

# Run the scheduler that closes due auctions, while restarting it if it ever stops.
su -s /bin/sh www-data -c 'while true; do php artisan schedule:work; sleep 1; done' &

# Start nginx in foreground (keeps container alive)
exec nginx -g "daemon off;"
