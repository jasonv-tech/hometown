# The open edition: assets built with Node, PHP dependencies with Composer, served by PHP-FPM behind nginx.
FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev

FROM php:8.4-fpm-alpine
RUN apk add --no-cache icu-dev libpng-dev libzip-dev oniguruma-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql intl gd zip bcmath exif pcntl opcache \
    && pecl install redis && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS
WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY deploy/community/php.ini /usr/local/etc/php/conf.d/hometown.ini
COPY deploy/community/entrypoint.sh /usr/local/bin/hometown-entrypoint
RUN chmod +x /usr/local/bin/hometown-entrypoint && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["hometown-entrypoint"]
CMD ["php-fpm"]
