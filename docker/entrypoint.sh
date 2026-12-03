#!/bin/sh
#
# Boot script for the public demo container.
#
# Railway gives the container a $PORT and, per docs/deploy-demo.md, a volume at
# /data. Everything a visitor changes has to survive a redeploy, so the SQLite
# database, the seeded photos, admin uploads and logs live there instead of on
# the image filesystem, which is thrown away on every deploy.
set -eu

DATA_ROOT="${DATA_ROOT:-/data}"
PORT="${PORT:-8080}"

fail() {
    echo "sodai-demo: $1" >&2
    exit 1
}

[ -n "${APP_KEY:-}" ] || fail "APP_KEY is not set. Generate one locally with: php artisan key:generate --show"
[ "${DEMO_MODE:-}" = "true" ] || fail "DEMO_MODE must be true for the public demo (see docs/demo-mode.md)."

export DB_CONNECTION="${DB_CONNECTION:-sqlite}"

if [ "$DB_CONNECTION" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-$DATA_ROOT/demo.sqlite}"
    mkdir -p "$(dirname "$DB_DATABASE")"
    [ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
fi

# Apache listens on 80 inside the image; Railway routes to the port it assigned.
sed -i "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Persistent storage: demo photos, uploads and framework state.
mkdir -p "$DATA_ROOT/storage/app/public" \
    "$DATA_ROOT/storage/framework/cache/data" \
    "$DATA_ROOT/storage/framework/sessions" \
    "$DATA_ROOT/storage/framework/views" \
    "$DATA_ROOT/storage/logs"

rm -rf storage/app/public storage/framework storage/logs
ln -sfn "$DATA_ROOT/storage/app/public" storage/app/public
ln -sfn "$DATA_ROOT/storage/framework" storage/framework
ln -sfn "$DATA_ROOT/storage/logs" storage/logs
chown -R www-data:www-data "$DATA_ROOT"

php artisan config:cache --no-interaction
php artisan view:cache --no-interaction

# storage:link --force still errors when the link is already there, and this
# script runs with set -e. Recreate it unconditionally.
rm -rf public/storage
php artisan storage:link --no-interaction

php artisan migrate --force --no-interaction

if [ "$DB_CONNECTION" = "sqlite" ]; then
    # The demo catalog is seeded once per volume. Asking SQLite directly avoids
    # booting the framework a second time just to count rows.
    products="$(php -r '
        try {
            $pdo = new PDO("sqlite:".getenv("DB_DATABASE"));
            echo (int) $pdo->query("select count(*) from products")->fetchColumn();
        } catch (Throwable $e) {
            echo 0;
        }
    ')"

    if [ "$products" = "0" ]; then
        echo "sodai-demo: empty catalog on a new volume, seeding the demo data"
        php artisan demo:seed --force --no-interaction
    else
        echo "sodai-demo: catalog already seeded (${products} products), leaving it alone"
    fi
fi

# Laravel's scheduler runs demo:reset nightly (routes/console.php). There is no
# cron daemon in the image, so schedule:work runs beside Apache, as www-data:
# the framework writes cache, session and log files the web user has to be
# able to rewrite later. Started after the seed so the first run cannot race a
# fresh volume.
if command -v su >/dev/null 2>&1; then
    su -s /bin/sh www-data -c "exec php artisan schedule:work" &
else
    php artisan schedule:work &
fi

scheduler="$!"
sleep 2

if kill -0 "$scheduler" 2>/dev/null; then
    echo "sodai-demo: scheduler running; the demo resets nightly at 03:00 app time"
else
    echo "sodai-demo: WARNING the scheduler did not start, so the demo will not reset nightly" >&2
fi

echo "sodai-demo: ready on port ${PORT}"
exec "$@"
