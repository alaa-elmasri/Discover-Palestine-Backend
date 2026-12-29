#!/bin/sh

set -e

# Use Render's assigned port, or 80 locally.
PORT="${PORT:-80}"

# Configure Apache to listen on the selected port.
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf

# Replace the port placeholder in the virtual host.
sed -i "s/__PORT__/${PORT}/g" \
    /etc/apache2/sites-available/000-default.conf

# Ensure Laravel writable directories have correct permissions.
chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# Run database migrations safely.
php artisan migrate --force

# Create the public storage symbolic link.
php artisan storage:link || true

# Start Apache in the foreground.
exec apache2-foreground
