FROM php:8.4-fpm-bookworm


FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libonig-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY public/ ./public/
COPY src/ ./src/
COPY bin/ ./bin/

RUN mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/www/html /var/lib/php/sessions

USER www-data

EXPOSE 10000

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t /var/www/html/public"]
