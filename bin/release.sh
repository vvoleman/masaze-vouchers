#!/usr/bin/env bash
# Sestaví instalovatelný ZIP pluginu do dist/ (jen produkční závislosti).
set -euo pipefail
cd "$(dirname "$0")/.."
version=$(sed -n 's/^ \* Version: *//p' vvoleman-vouchers.php | tr -d '\r ')
stage=$(mktemp -d)
mkdir "$stage/vvoleman-vouchers"
rsync -a --exclude-from=.distignore ./ "$stage/vvoleman-vouchers/"
cp composer.json "$stage/vvoleman-vouchers/"
[ -f composer.lock ] && cp composer.lock "$stage/vvoleman-vouchers/"
(cd "$stage/vvoleman-vouchers" && composer install --no-dev --classmap-authoritative --no-interaction --quiet && rm -f composer.json composer.lock)
mkdir -p dist
(cd "$stage" && zip -qr "vvoleman-vouchers-$version.zip" vvoleman-vouchers)
mv "$stage/vvoleman-vouchers-$version.zip" dist/
echo "dist/vvoleman-vouchers-$version.zip"
