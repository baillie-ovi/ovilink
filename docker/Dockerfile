# OviLink — optional container image (PHP 8.3 + Apache).
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libwebp-dev libzip-dev libpq-dev libicu-dev libsqlite3-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd pdo_sqlite pdo_pgsql pdo_mysql zip intl exif opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/ovilink/public \
    OVILINK_ENV_FILE=/var/www/ovilink/storage/.env
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && { echo 'upload_max_filesize=12M'; echo 'post_max_size=14M'; echo 'expose_php=Off'; echo 'opcache.validate_timestamps=0'; } > /usr/local/etc/php/conf.d/ovilink.ini

WORKDIR /var/www/ovilink
COPY . .
RUN rm -rf .git tests/e2e/output && chown -R www-data:www-data storage

VOLUME ["/var/www/ovilink/storage"]
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health") === false && @file_get_contents("http://127.0.0.1/install") === false ? 1 : 0);'
