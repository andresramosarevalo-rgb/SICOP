# Imagen de producción. El desarrollo local sigue en Sail (compose.yaml).
FROM dunglas/frankenphp:1-php8.5 AS base
RUN install-php-extensions gd pdo_pgsql zip
WORKDIR /app

FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
COPY . .
RUN composer install --no-dev --no-interaction --optimize-autoloader
# Wayfinder ejecuta artisan durante el build: PHP y Node van en la misma etapa.
RUN npm ci && npm run build && rm -rf node_modules

FROM base
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    # Los soportes admiten 5 MB (StoreGastoCajaRequest); PHP trae 2 MB por defecto.
    && printf 'upload_max_filesize=6M\npost_max_size=8M\n' > "$PHP_INI_DIR/conf.d/sicop.ini"
# Render no permite ejecutar binarios con capacidades; solo harían falta en puertos menores a 1024.
RUN setcap -r /usr/local/bin/frankenphp
COPY --from=build /app /app
# La configuración se cachea al arrancar porque las variables las pone el hosting.
CMD ["sh", "-c", "php artisan migrate --force && php artisan optimize && SERVER_NAME=\":${PORT:-8080}\" exec frankenphp run --config /etc/frankenphp/Caddyfile"]
