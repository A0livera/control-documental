# Imagen de la demostración en línea. Cada arranque crea una base de datos
# nueva con datos ficticios: no sirve para guardar documentos reales.

FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize --ignore-platform-reqs

FROM node:24-slim AS recursos
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=dependencias /app ./
RUN npm run build

FROM dunglas/frankenphp:php8.4
WORKDIR /app
ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_NAME="Control documental" \
    APP_LOCALE=es \
    APP_FAKER_LOCALE=es_ES \
    DOCUMENTAL_DEMOSTRACION=true \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/tmp/demostracion.sqlite \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=array \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    TRUSTED_PROXIES=*
COPY --from=dependencias /app ./
COPY --from=recursos /app/public/build ./public/build
# El servidor usa un puerto alto, así que no necesita permisos especiales.
RUN setcap -r /usr/local/bin/frankenphp \
    && chown -R www-data:www-data storage bootstrap/cache /data /config
USER www-data
CMD ["sh", "docker/iniciar.sh"]
