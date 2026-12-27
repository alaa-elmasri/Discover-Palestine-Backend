
#!/bin/sh

set -e

PORT="${PORT:-80}"

sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf

sed -i "s/__PORT__/${PORT}/g" \
    /etc/apache2/sites-available/000-default.conf

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

php artisan storage:link || true

exec apache2-foreground
