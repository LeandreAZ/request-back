# image du back : php 8.4 + apache, le code est copié dedans (pas de volume)
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-install intl opcache pdo_pgsql zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# vhost qui sert public/ et renvoie tout vers index.php
COPY docker/php/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite

# le premier chargement en dev peut etre long, on laisse de la marge
RUN { echo "memory_limit = 512M"; echo "max_execution_time = 120"; } > "$PHP_INI_DIR/conf.d/app.ini"

WORKDIR /var/www/html

EXPOSE 80
