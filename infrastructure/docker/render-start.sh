#!/bin/sh
set -e

cd /var/www/html

mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/private/resumes bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Run migrations and idempotent seeders in background so Nginx binds port 8080 immediately
(
  php artisan migrate --force || true
  php artisan db:seed --class=RolePermissionSeeder --force || true
  php artisan db:seed --class=AiModelAndScoringSeeder --force || true
  php artisan db:seed --class=DemoDataSeeder --force || true
  php artisan db:seed --class=BulkDemoDataSeeder --force || true
  php artisan config:cache || true
  php artisan route:cache || true
) >> /var/www/html/storage/logs/boot-seed.log 2>&1 &

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/talentiq.conf
