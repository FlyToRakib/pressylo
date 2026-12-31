#!/bin/sh
# Measures the website with Lighthouse, with the sample newspaper and own ads,
# behind a small page cache.
set -eu
cd site
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
# Debugging is slow, and no newspaper has it.
wp config set WP_DEBUG false --raw --quiet
wp eval-file ../tools/wordpress/add-samples.php
wp post delete 1 --force --quiet
# Sample articles are hidden from search engines. Here they count as real ones.
wp eval 'delete_metadata( "post", 0, Pressylo\Modules\FrontPage\SampleNewspaper::MARK, "", true );'
wp option update blogname 'Pressylo Daily' --quiet
wp option update blogdescription 'News for everybody' --quiet
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8081 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
node ../tools/wordpress/page-cache.mjs 8080 8081 &
cache=$!
sleep 1
# The picture of the theme for WordPress.org.
mkdir -p ../test-results/speed/wordpress-org
npx playwright screenshot --channel=chrome --viewport-size=1200,900 --wait-for-timeout=2000 http://127.0.0.1:8080/ ../test-results/speed/screenshot.png
npx playwright screenshot --channel=chrome --viewport-size=1440,900 --wait-for-timeout=2000 http://127.0.0.1:8080/ ../test-results/speed/wordpress-org/screenshot-5.png
kill "$cache"
wp eval-file ../tools/wordpress/add-ads.php
node ../tools/wordpress/page-cache.mjs 8080 8081 &
cache=$!
trap 'kill "$server" "$cache" 2>/dev/null || true' EXIT
sleep 1
wp eval-file ../tools/wordpress/list-addresses.php > ../test-addresses.json
cd ..
result=0
node tools/wordpress/measure-speed.mjs test-addresses.json test-results/speed || result=$?
# The other pictures of the plugin for WordPress.org.
kill "$cache" "$server"
cd site
PRESSYLO_TEST_PASSWORD="$(openssl rand -hex 16)"
export PRESSYLO_TEST_PASSWORD
article="$(wp eval-file ../tools/wordpress/prepare-store-pictures.php)"
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
sleep 1
cd ..
node tools/wordpress/take-store-pictures.mjs "$article" test-results/speed/wordpress-org
exit "$result"
