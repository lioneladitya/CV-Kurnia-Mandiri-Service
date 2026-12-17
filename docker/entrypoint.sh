#!/usr/bin/env bash
set -e

PORT="${PORT:-7860}"

export APP_NAME="${APP_NAME:-CV. KURNIA MANDIRI SERVICE}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export WORKSHOP_REDIRECT_HOME_TO_LOGIN="${WORKSHOP_REDIRECT_HOME_TO_LOGIN:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
export DB_SSLMODE="${DB_SSLMODE:-require}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
export SESSION_SAME_SITE="${SESSION_SAME_SITE:-none}"
export SESSION_PARTITIONED_COOKIE="${SESSION_PARTITIONED_COOKIE:-true}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export AUTO_SEED_IF_EMPTY="${AUTO_SEED_IF_EMPTY:-true}"

printf "Listen %s\n" "${PORT}" > /etc/apache2/ports.conf
cat <<EOF > /etc/apache2/sites-available/000-default.conf
<VirtualHost *:${PORT}>
    ServerAdmin webmaster@localhost
    DocumentRoot /var/www/html/public

    <Directory /var/www/html/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog /proc/self/fd/2
    CustomLog /proc/self/fd/1 combined
</VirtualHost>
EOF

mkdir -p \
    /tmp/apache2 \
    /tmp/apache2-lock \
    /tmp/apache2-log \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/bootstrap/cache

php artisan config:clear --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

php artisan migrate --force --no-interaction

if [ "${AUTO_SEED_IF_EMPTY}" = "true" ]; then
    USER_COUNT="$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class); $kernel->bootstrap(); try { echo App\Models\User::query()->count(); } catch (Throwable $e) { echo "-1"; }')"
    if [ "${USER_COUNT}" = "0" ]; then
        php artisan db:seed --force --no-interaction
    fi
fi

exec apache2-foreground
