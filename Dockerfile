# ---------- Étape 1 : Installation des dépendances PHP ----------
FROM composer:2 AS build

WORKDIR /app

# Copie du projet (vendor, node_modules et .env exclus via .dockerignore)
COPY . .

# Installation des dépendances de production
# --no-scripts : on évite d'exécuter artisan pendant le build (pas d'env ni de base à ce stade)
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --optimize-autoloader

# ---------- Étape 2 : Image d'exécution ----------
FROM php:8.2-cli

WORKDIR /var/www/html

# Extensions PHP requises par Laravel + driver MySQL (base Aiven)
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        default-libmysqlclient-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip bcmath opcache \
    && docker-php-ext-enable opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Copie de l'application complète depuis l'étape de build
COPY --from=build /app /var/www/html

# Permissions des dossiers d'écriture Laravel
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Script de démarrage (migrations + serveur)
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

# Nombre de workers pour le serveur PHP intégré
ENV PHP_CLI_SERVER_WORKERS=4

# Port utilisé par Render (via la variable d'environnement $PORT)
EXPOSE 8080

CMD ["/usr/local/bin/start.sh"]
