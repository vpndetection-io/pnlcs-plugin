#!/bin/bash

# The unit suite on PHP 8.4, pnlcs's own floor, against the built add-on's autoloader: the classes
# that need no panel run on the scoped SDK, beside the Guzzle composer.json pins to the panel's.
#
#   ./scripts/test.sh
#   PHP_VERSION=8.5 ./scripts/test.sh

set -euo pipefail

cd "$(dirname "$0")/.."

PHP_VERSION="${PHP_VERSION:-8.4}"
declare -A PHP_IMAGES=([8.4]=php:8.4.27-cli [8.5]=php:8.5.12-cli)
image="${PHP_IMAGES[$PHP_VERSION]:-}"
[ -n "$image" ] || { echo "no image pinned for PHP ${PHP_VERSION}" >&2; exit 1; }

./scripts/build.sh --no-zip
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "${PWD}:/app" -w /app composer:2.10.3 \
    install --no-progress --no-interaction --quiet
docker run --rm -u "$(id -u):$(id -g)" -v "${PWD}:/app" -w /app "$image" php vendor/bin/phpunit "$@"
