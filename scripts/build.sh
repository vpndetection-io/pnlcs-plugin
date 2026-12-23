#!/bin/bash

# Builds the add-on as pnlcs loads it: dist/VPNDetection/, the folder an operator puts in the panel's
# modules/Addons/, and dist/vpndetection-pnlcs-<version>.zip for the GitHub Release.
#
#   ./scripts/build.sh            # the folder and the zip
#   ./scripts/build.sh --no-zip   # the folder alone, for the test scripts
#
# composer installs the SDK as composer.lock pins it, PHP-Scoper moves the SDK alone under
# VPNDetection\Pnlcs\Vendor, and composer writes a classmap of the add-on and the
# scoped SDK. Guzzle and PSR are left out: the add-on runs on the panel's. Both run in the official
# composer image, so the box needs docker and zip, and no PHP.

set -euo pipefail

cd "$(dirname "$0")/.."

COMPOSER_IMAGE="composer:2.10.3"
SCOPER_VERSION="0.18.20"
SCOPER_SHA256="5e35e4a89ea53b2c70a19bfa8a856e4f9080aa12eb13a5bce650bb69d08eb122"
# The folder pnlcs reads the add-on from, also its module class's prefix, and the SDK's package.
DIR="VPNDetection"
SDK="vpndetection/vpndetection"
NAMESPACE="VPNDetection"

zip=y
case "${1:-}" in
    "") ;;
    --no-zip) zip=n ;;
    *) echo "usage: build.sh [--no-zip]" >&2; exit 1 ;;
esac

module="src/${DIR}Module.php"
version="$(sed -n "s/^    public const VERSION = '\(.*\)';$/\1/p" "$module")"
[ -n "$version" ] || { echo "${module} has no VERSION constant" >&2; exit 1; }

# PHP-Scoper, pinned by checksum and kept between builds.
cache="${XDG_CACHE_HOME:-${HOME}/.cache}/vpndetection-pnlcs"
scoper="${cache}/php-scoper-${SCOPER_VERSION}.phar"
mkdir -p "$cache"
if ! echo "${SCOPER_SHA256}  ${scoper}" | sha256sum -c --quiet > /dev/null 2>&1 ; then
    curl -fsSL --max-time 120 -o "${scoper}.part" \
        "https://github.com/humbug/php-scoper/releases/download/${SCOPER_VERSION}/php-scoper.phar"
    echo "${SCOPER_SHA256}  ${scoper}.part" | sha256sum -c --quiet ||
        { echo "php-scoper ${SCOPER_VERSION} does not match its pinned checksum" >&2; rm -f "${scoper}.part"; exit 1; }
    mv "${scoper}.part" "$scoper"
fi

work="build"
out="dist/${DIR}"
rm -rf "$work" "$out"
mkdir -p "${work}/install" "$out" dist
cp composer.json composer.lock scoper.inc.php "${work}/install/"

function in_image() {
    docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "${PWD}:/app" -v "${cache}:/cache:ro" \
        -w "/app/$1" "$COMPOSER_IMAGE" "${@:2}"
}

echo "==> composer install --no-dev"
in_image "${work}/install" composer install --no-dev --no-progress --prefer-dist --no-interaction --quiet
echo "==> php-scoper, the SDK alone"
in_image "${work}/install" php "/cache/$(basename "$scoper")" add-prefix --output-dir=../scoped \
    --config=scoper.inc.php --force --no-interaction --quiet

echo "==> ${out}"
cp -R src/. "$out/"
cp LICENSE "$out/"
# PHP-Scoper writes its files under their common folder, so the SDK's root is found by its client.
client="$(find "${work}/scoped" -path '*/src/Client.php' | head -1)"
[ -n "$client" ] || { echo "php-scoper wrote no src/Client.php" >&2; exit 1; }
mkdir -p "${out}/vendor/${SDK}"
cp -R "$(dirname "$(dirname "$client")")/." "${out}/vendor/${SDK}/"
# The autoloader's own composer.json: a classmap of the add-on and the scoped SDK, with a suffix of
# the add-on's own, so its class never shares a name with the panel's.
jq -n --arg suffix "${NAMESPACE}Pnlcs" --arg sdk "vendor/${SDK}/src/" '{
    autoload: {classmap: [".", $sdk], "exclude-from-classmap": ["hooks.php"]},
    config: {"autoloader-suffix": $suffix}
}' > "${out}/composer.json"
in_image "$out" composer dump-autoload --no-dev --classmap-authoritative --no-interaction --quiet
rm "${out}/composer.json"
# Composer's runtime, which the classmap names and dump-autoload leaves unwritten with no package
# installed: the SDK reads its own version from Composer\InstalledVersions for its User-Agent.
cp "${work}/install/vendor/composer/installed.php" "${work}/install/vendor/composer/InstalledVersions.php" \
    "${out}/vendor/composer/"

# Nothing of the SDK may still be named as itself, in a string or a comment either: it holds the types it
# reads an answer by as strings, and one naming a class that moved fails the lookup. And nothing of Guzzle or
# PSR may ship.
unscoped="$(grep -rnoP "^namespace ${NAMESPACE};|(?<![\w\\\\])\\\\*(?!${NAMESPACE}\\\\+Pnlcs\\\\)${NAMESPACE}\\\\[A-Z\\\\][\w\\\\]*" \
    "${out}/vendor" --include='*.php' || true)"
if [ -n "$unscoped" ] ; then
    echo "these SDK files still name a class by the namespace it moved from:" >&2
    head -20 <<< "$unscoped" >&2
    exit 1
fi
shipped="$(find "${out}/vendor" -mindepth 1 -maxdepth 1 -type d ! -name composer ! -name "${SDK%%/*}")"
[ -z "$shipped" ] || { echo "the add-on ships packages the panel already has: ${shipped}" >&2; exit 1; }

rm -rf "$work"
if [ "$zip" = y ] ; then
    zipfile="vpndetection-pnlcs-${version}.zip"
    rm -f "dist/${zipfile}"
    (cd dist && zip -qr -X "$zipfile" "$DIR")
    echo "dist/${zipfile}: $(du -h "dist/${zipfile}" | cut -f1)"
fi
