# syntax=docker/dockerfile:1
FROM node:24-bookworm-slim AS frontend
WORKDIR /build
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM dunglas/frankenphp:1-php8.5-bookworm AS base
RUN install-php-extensions pdo_pgsql zip
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
# PHP's default of 30 seconds is shorter than an answer of a local model on a CPU.
RUN echo "max_execution_time = 330" > "$PHP_INI_DIR/conf.d/app.ini"
ENV SERVER_NAME=:8080 COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /app
EXPOSE 8080

# Source code and vendor are mounted, see compose.dev.yaml
FROM base AS dev
HEALTHCHECK NONE

FROM base AS app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize
COPY --from=frontend /build/dist ./public/ui
CMD ["sh", "docker/start.sh"]
