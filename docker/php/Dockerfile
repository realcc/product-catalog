FROM php:8.4-fpm-alpine

RUN apk add --no-cache oniguruma-dev \
    && docker-php-ext-install pdo_mysql mbstring

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
