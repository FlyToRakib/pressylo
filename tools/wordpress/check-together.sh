#!/bin/sh
# Pressylo together with ten other themes and with well known plugins for
# search, cache, security and languages. Each is tried alone.
set -eu
cd site
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
wp eval-file ../tools/wordpress/add-samples.php
wp eval-file ../tools/wordpress/add-classifieds.php
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
wp eval-file ../tools/wordpress/list-addresses.php > ../test-addresses.json
article="$(wp eval 'echo url_to_postid( json_decode( file_get_contents( "../test-addresses.json" ), true )["article"] );')"
result=0
number=0

# A changed headline must be on the page at once, whatever stands between. Only
# W3 Total Cache shows an old page for 30 seconds more while it makes the new one.
look() {
	number=$((number + 1))
	rm -f wp-content/debug.log
	node ../tools/wordpress/visit-pages.mjs ../test-addresses.json "$1, first visit" || result=1
	wp post update "$article" --post_title="Changed headline $number" --quiet || result=1
	if [ "$1" = 'plugin w3-total-cache' ]; then
		sleep 31
	fi
	node ../tools/wordpress/visit-pages.mjs ../test-addresses.json "$1, after a change" "Changed headline $number" || result=1
	# Notices of others are not ours.
	if [ -f wp-content/debug.log ] && grep -iE 'fatal|plugins/pressylo/|themes/pressylo-daily/' wp-content/debug.log; then
		echo "FAILED $1, messages above"
		result=1
	fi
}

for theme in twentytwentyfive twentytwentyfour twentytwentyone astra kadence blocksy oceanwp generatepress hello-elementor hello-biz; do
	wp theme install "$theme" --activate --quiet
	look "theme $theme"
done
wp theme activate pressylo-daily --quiet

for plugin in wordpress-seo seo-by-rank-math all-in-one-seo-pack litespeed-cache w3-total-cache wp-super-cache wp-fastest-cache wp-optimize wordfence better-wp-security polylang wp-consent-api; do
	wp plugin install "$plugin" --activate --quiet
	if [ "$plugin" = w3-total-cache ]; then
		wp w3-total-cache option set pgcache.enabled true --type=boolean --quiet || true
	fi
	look "plugin $plugin"
	wp plugin deactivate "$plugin" --quiet
	wp plugin uninstall "$plugin" --quiet || true
	rm -f wp-content/advanced-cache.php wp-content/object-cache.php wp-content/db.php
done
exit "$result"
