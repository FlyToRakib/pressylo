#!/bin/sh
# Installs WordPress in ./site with both packages. Used by the tests on GitHub.
# Needs: a database on 127.0.0.1 (root, root), WP-CLI, and the zips in dist/.
set -eu
version="${1:-latest}"
mkdir -p site
cd site
wp core download --version="$version" --quiet
wp config create --dbname=pressylo --dbuser=root --dbpass=root --dbhost=127.0.0.1 --quiet --extra-php <<'PHP'
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
PHP
wp db create --quiet
wp core install --url=http://127.0.0.1:8080 --title='Test newspaper' --admin_user=owner --admin_password="$(openssl rand -hex 16)" --admin_email=owner@example.com --skip-email --quiet
wp plugin install ../dist/pressylo.zip --activate
wp theme install ../dist/pressylo-daily.zip --activate
wp eval-file ../tools/wordpress/switch-modules-on.php
