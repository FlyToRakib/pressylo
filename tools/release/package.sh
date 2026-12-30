#!/bin/sh
# Makes the two zip files: dist/pressylo.zip and dist/pressylo-daily.zip.
set -eu
cd "$(dirname "$0")/../.."
rm -rf dist
mkdir -p dist/pressylo dist/pressylo-daily
rsync -a --exclude tests --exclude vendor --exclude '.*' plugin/ dist/pressylo/
composer install --working-dir=dist/pressylo --no-dev --no-scripts --optimize-autoloader --no-interaction --quiet
rsync -a --exclude '.*' theme/ dist/pressylo-daily/
cd dist
zip -qr pressylo.zip pressylo
zip -qr pressylo-daily.zip pressylo-daily
ls -l ./*.zip
