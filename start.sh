#!/bin/bash
set -e
 
PORT="${PORT:-80}"
 
sed -i "s/80/${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf
 
sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|g' /etc/apache2/sites-available/000-default.conf
 
php artisan config:clear
php artisan migrate --force
php artisan storage:link || true
 
apache2-foreground
