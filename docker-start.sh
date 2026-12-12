#!/bin/sh
set -e
PORT="${PORT:-8080}"
# Railway: make sure only the prefork MPM is enabled (mod_php needs it)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork >/dev/null
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
if [ -n "$STORAGE_PATH" ]; then mkdir -p "$STORAGE_PATH"; chown -R www-data:www-data "$STORAGE_PATH"; fi
cd /var/www/backend && php bin/migrate.php || echo "migrate failed — will retry on next start"
[ -n "$STORAGE_PATH" ] && chown -R www-data:www-data "$STORAGE_PATH" || true
exec apache2-foreground
