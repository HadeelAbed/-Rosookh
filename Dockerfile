# syntax=docker/dockerfile:1
#
# صورة إنتاج لموقع رُسوخ: Nginx + PHP-FPM + أصول Vite مبنية داخل الصورة.
# تعمل على Render أو أي استضافة تدعم Docker.

# ---------- 1) بناء أصول الواجهة ----------
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# ---------- 2) تبعيات PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

# ---------- 3) الصورة النهائية ----------
FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache nginx supervisor icu-dev libzip-dev oniguruma-dev sqlite-dev curl \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_mysql pdo_sqlite mbstring intl zip bcmath opcache pcntl \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/rosookh.conf
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-rosookh.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-rosookh.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

RUN chmod +x /usr/local/bin/entrypoint \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && rm -f public/hot

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    RUN_MIGRATIONS=true \
    PORT=8080

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
