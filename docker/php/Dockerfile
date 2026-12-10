FROM composer:2 AS composer
FROM php:8.4-fpm
RUN apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev unzip git \
    && docker-php-ext-install pdo_mysql curl opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/demo.ini
COPY docker/php/entrypoint.sh /usr/local/bin/demo-entrypoint
RUN chmod +x /usr/local/bin/demo-entrypoint
WORKDIR /app
ENTRYPOINT ["demo-entrypoint"]
CMD ["php-fpm"]
