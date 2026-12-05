FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

FROM node:22-alpine3.22 AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=vendor /app/vendor ./vendor

RUN npm run build

FROM php:8.4-cli-alpine3.22 AS app

RUN apk add --no-cache curl libstdc++ libgcc postgresql-dev supervisor oniguruma-dev \
    && docker-php-ext-install pdo_pgsql pcntl mbstring \
    && rm -rf /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=frontend /usr/local/bin/node /usr/local/bin/node

RUN node --version | grep '^v22\.'

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
COPY --from=frontend /app/bootstrap/ssr ./bootstrap/ssr
COPY scripts/supervisord.conf /etc/supervisord.conf

RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --no-interaction

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    INERTIA_SSR_ENABLED=true \
    INERTIA_SSR_URL=http://127.0.0.1:13714 \
    PORT=8000

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=5s --start-period=30s --retries=5 \
    CMD sh scripts/healthcheck.sh

CMD ["sh", "scripts/start-container.sh"]
