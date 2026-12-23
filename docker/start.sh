#!/bin/sh
set -e

php artisan migrate --force
php artisan knowledge:import
exec frankenphp run --config /etc/frankenphp/Caddyfile
