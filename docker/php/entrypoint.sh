#!/bin/sh
set -eu
rm -f /tmp/demo-ready
# El volumen vendor se mantiene separado del código local.
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-interaction --prefer-dist --no-progress
touch /tmp/demo-ready
exec docker-php-entrypoint "$@"
