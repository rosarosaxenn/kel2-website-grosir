
FROM php:8.3-apache

RUN apt-get update && apt-get install -y libicu-dev libzip-dev libpq-dev unzip git \
    && docker-php-ext-install intl pgsql pdo_pgsql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction

RUN chown -R www-data:www-data writable

# Fix read-only filesystem pada Hostless
RUN mkdir -p /tmp/apache2 \
    && chmod 1777 /tmp/apache2 \
    && sed -i 's|/var/run/apache2|/tmp/apache2|g; s|/var/lock/apache2|/tmp/apache2|g' /etc/apache2/envvars

EXPOSE 80
