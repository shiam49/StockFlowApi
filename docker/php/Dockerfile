FROM php:8.4-fpm-alpine

# System packages needed by Composer and the PHP extensions below
RUN apk add --no-cache git unzip icu-libs \
    && apk add --no-cache --virtual .build-deps icu-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql intl opcache \
    && pecl install xdebug-3.5.3 \
    && docker-php-ext-enable xdebug \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/stockflow.ini
COPY xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug-settings.ini

WORKDIR /var/www/html
