#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

sed -i "s/Listen [0-9]\+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

php artisan config:clear --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

php artisan migrate --force --no-interaction

if [ "${AUTO_SEED_IF_EMPTY:-true}" = "true" ]; then
    USER_COUNT="$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class); $kernel->bootstrap(); try { echo App\Models\User::query()->count(); } catch (Throwable $e) { echo "-1"; }')"
    if [ "${USER_COUNT}" = "0" ]; then
        php artisan db:seed --force --no-interaction
    fi
fi

exec apache2-foreground
