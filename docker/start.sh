#!/bin/sh
set -eu
chown www-data:www-data /var/www/storage/uploads /var/lib/php/sessions
php /var/www/bin/seed.php
exec apache2-foreground
