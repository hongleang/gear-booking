# syntax=docker/dockerfile:1

# Floating minor tag: rebuild with `docker compose build --pull` to pick up the newest PHP patch release.
ARG PHP_VERSION=8.5
ARG NODE_VERSION=22

FROM node:${NODE_VERSION}-slim AS node

FROM composer:2 AS composer

# Shared PHP-FPM base with the extensions the app needs. OPcache is built into PHP 8.5.
FROM php:${PHP_VERSION}-fpm AS base

RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl pcntl pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Composer and Node are needed at build time: the Vite Wayfinder plugin runs `php artisan`,
# so assets must be built in an image that has both runtimes.
FROM base AS tooling

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Local development image. Source is bind-mounted by docker-compose.yml.
# The container user is mapped to the host user so bind-mounted files stay editable.
FROM tooling AS dev

ARG UID=1000
ARG GID=1000
RUN groupmod -o -g "${GID}" www-data && usermod -o -u "${UID}" -g "${GID}" www-data \
    && mkdir -p /home/www-data && usermod -d /home/www-data www-data \
    && chown -R www-data:www-data /var/www/html /home/www-data

# A writable home for tools that keep config or cache there (Tinker, Composer, npm).
ENV HOME=/home/www-data

USER www-data

# Build stage for the production image.
FROM tooling AS build

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && npm run build \
    && rm -rf node_modules

# Production image: code, optimised vendor and built assets only.
FROM base AS production

COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html

USER www-data
