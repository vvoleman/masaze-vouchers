#!/usr/bin/env bash
# Sestaví instalovatelný ZIP pluginu do dist/ (jen produkční závislosti).
set -euo pipefail
cd "$(dirname "$0")/.."
version=$(sed -n 's/^ \* Version: *//p' annalou-vouchers.php | tr -d '\r ')
stage=$(mktemp -d)
mkdir "$stage/annalou-vouchers"
rsync -a --exclude-from=.distignore ./ "$stage/annalou-vouchers/"
cp composer.json "$stage/annalou-vouchers/"
[ -f composer.lock ] && cp composer.lock "$stage/annalou-vouchers/"
(cd "$stage/annalou-vouchers" && composer install --no-dev --classmap-authoritative --no-interaction --quiet && rm -f composer.json composer.lock)
mkdir -p dist
(cd "$stage" && zip -qr "annalou-vouchers-$version.zip" annalou-vouchers)
mv "$stage/annalou-vouchers-$version.zip" dist/
echo "dist/annalou-vouchers-$version.zip"
