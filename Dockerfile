# syntax=docker/dockerfile:1

# Production image for Sulu (PHP-FPM + Nginx). Usage and volumes: see docs/docker.md
# Versions are kept in line with .ddev/config.yaml (PHP 8.4, Node 24).

#######################################
# Stage: base - PHP-FPM with required extensions
#######################################
FROM php:8.4-fpm-alpine AS base

# Pinned installer version (no "latest" download at build time)
COPY --from=mlocati/php-extension-installer:2.12.0 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl gd zip exif apcu opcache

COPY docker/php/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache-prod.ini
COPY docker/php/zz-app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

#######################################
# Stage: composer_build - PHP dependencies and application code
#######################################
FROM base AS composer_build

ENV COMPOSER_ALLOW_SUPERUSER=1

# Dependencies first (better layer caching on source changes)
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-progress --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

#######################################
# Stage: node_build - website (Encore/Tailwind) and admin (React) assets
#######################################
FROM node:24-alpine AS node_build

WORKDIR /app
# vendor/ is required: package.json files reference bundle assets via "file:vendor/..."
COPY --from=composer_build /app /app

# Website first, admin second: Encore's cleanupOutputBeforeBuild() wipes public/build
RUN npm ci && npm run build
RUN cd assets/admin && npm ci && npm run build

#######################################
# Stage: runtime - lean production image
#######################################
FROM base AS runtime

ARG APP_ENV=prod
ENV APP_ENV=$APP_ENV

COPY --from=composer_build /app /app
COPY --from=node_build /app/public/build /app/public/build

# Build-time secret only to boot the kernel for assets:install; the real one comes from the environment
RUN APP_SECRET=build-only php bin/adminconsole assets:install public --env="$APP_ENV" \
    && rm -rf var/cache/* \
    && mkdir -p var/cache var/log var/share var/storage var/indexes public/uploads config/jwt \
    && chown -R www-data:www-data var public/uploads

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

USER www-data

EXPOSE 9000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

#######################################
# Stage: nginx - serves static files, passes everything else to the "app" service
#######################################
FROM nginx:1.28-alpine AS nginx

# Rendered to /etc/nginx/conf.d/default.conf by the image's entrypoint (FPM_HOST from docker-compose.yml)
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=runtime /app/public /app/public
