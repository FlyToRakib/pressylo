#!/bin/sh
# An update brings a mistake, so the owner goes back to the version before. It
# has to run with the new tables, and the new version again after that.
# The older zips are in older/.
set -eu
cd site
wp eval-file ../tools/wordpress/add-samples.php
wp eval-file ../tools/wordpress/add-classifieds.php
articles="$(wp post list --post_status=any --format=count)"
wp plugin install ../older/pressylo.zip --force
wp theme install ../older/pressylo-daily.zip --force
test "$(wp post list --post_status=any --format=count)" = "$articles"
wp cron event run --due-now
echo "OK back to $(wp plugin get pressylo --field=version)"
cd ..
sh tools/wordpress/check-pages.sh
