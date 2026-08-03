#!/bin/sh
set -e

cd /var/www/html

echo "==> Génération de APP_KEY si absent"
php artisan key:generate --force --no-interaction || true

echo "==> Découverte des packages Laravel"
php artisan package:discover --ansi --no-interaction || true

echo "==> Migration de la base de données"
php artisan migrate --force --no-interaction

echo "==> Cache de configuration"
php artisan config:cache --no-interaction || true

echo "==> Démarrage du serveur sur 0.0.0.0:${PORT:-8080}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
