cat > /home/hugolemos/dev/finance-control/docker/entrypoint.sh << 'EOF'
#!/bin/sh
set -e

chmod -R 755 /var/www

if [ ! -f /var/www/vendor/autoload.php ]; then
    composer install --optimize-autoloader --no-dev
fi

chown -R www-data:www-data \
    /var/www/storage \
    /var/www/bootstrap/cache

php artisan config:clear
php artisan key:generate --force 2>/dev/null || true

exec php-fpm
EOF

chmod +x /home/hugolemos/dev/finance-control/docker/entrypoint.sh
docker compose restart app