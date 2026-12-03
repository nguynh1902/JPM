# syntax=docker/dockerfile:1.7
FROM php:8.3-fpm-alpine

WORKDIR /var/www/html

# Runtime libraries required by gd (webp/avif/jpeg/png), zip (openspout), intl, mbstring
RUN apk add --no-cache \
    freetype \
    icu-libs \
    libavif \
    libjpeg-turbo \
    libpng \
    libwebp \
    libzip \
    oniguruma \
    su-exec \
  && apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    freetype-dev \
    icu-dev \
    libavif-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    oniguruma-dev \
  && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-avif \
  && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    gd \
    intl \
    mbstring \
    opcache \
    pcntl \
    pdo_mysql \
    zip \
  && pecl install redis \
  && docker-php-ext-enable redis \
  && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --optimize-autoloader

COPY . .
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-jpm-production.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize CRLF line endings when built on Windows hosts & generate autoload/package cache
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
  && chmod +x /usr/local/bin/entrypoint.sh \
  && composer dump-autoload --no-dev --optimize --no-scripts \
  && php artisan package:discover --ansi --no-interaction || true \
  && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs public/uploads bootstrap/cache \
  && chown -R www-data:www-data storage public/uploads bootstrap/cache

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
