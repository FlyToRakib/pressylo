#!/bin/sh
# Makes the two zip files: dist/pressylo.zip and dist/pressylo-daily.zip.
# Build the Newsroom before: npm run build.
set -eu
cd "$(dirname "$0")/../.."
test -f plugin/build/app.js || { echo "Please run \"npm run build\" first."; exit 1; }
rm -rf dist
mkdir -p dist/pressylo dist/pressylo-daily
rsync -a --exclude /app --exclude /tests --exclude /vendor --exclude '.*' plugin/ dist/pressylo/
composer install --working-dir=dist/pressylo --no-dev --no-scripts --optimize-autoloader --no-interaction --quiet
rm dist/pressylo/composer.lock
rsync -a --exclude '.*' theme/ dist/pressylo-daily/
cd dist
zip -qr pressylo.zip pressylo
zip -qr pressylo-daily.zip pressylo-daily
ls -l ./*.zip
# WordPress.org takes only normal file types. Fonts are explained in the readmes.
strange="$(find pressylo pressylo-daily -type f | grep -vE '\.(php|js|css|json|txt|md|png|jpe?g|webp|svg|gif|ico|pot|po|mo|xml|xsl|ttf|woff2)$|/(LICENSE|license|COPYING|OFL)$' || true)"
if [ -n "$strange" ]; then
	echo "These files do not belong into a zip:"
	echo "$strange"
	exit 1
fi
