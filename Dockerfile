# PSICO SERUMS: imagen de producción (Render u otro hosting con Docker).
# Ver DESPLIEGUE.md. Escucha en el puerto 8080.

# 1) CSS y JavaScript compilados (incluye el modo oscuro generado)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY scripts ./scripts
COPY resources ./resources
COPY app ./app
RUN npm run build

# 2) Aplicación PHP con Nginx + PHP-FPM
FROM serversideup/php:8.3-fpm-nginx

ENV PHP_OPCACHE_ENABLE=1 \
    LOG_OUTPUT_LEVEL=warn

USER root
RUN install-php-extensions pdo_pgsql intl

COPY --chown=www-data:www-data . /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build
COPY --chmod=755 docker/entrypoint.d/ /etc/entrypoint.d/

USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress

EXPOSE 8080
