#!/bin/sh
# The real web server LiteSpeed (OpenLiteSpeed) with its own cache plugin: pages
# come from the cache, and a change is on the page at once.
set -eu
cd site
site=http://127.0.0.1
wp option update home "$site" --quiet
wp option update siteurl "$site" --quiet
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
wp eval-file ../tools/wordpress/add-samples.php
wp plugin install litespeed-cache --activate --quiet
wp litespeed-option set cache true
printf 'apache_modules:\n  - mod_rewrite\n' > wp-cli.yml
wp rewrite flush --hard --quiet
cat .htaccess
wp eval-file ../tools/wordpress/list-addresses.php > ../test-addresses.json
article="$(wp eval 'echo url_to_postid( json_decode( file_get_contents( "../test-addresses.json" ), true )["article"] );')"
address="$(wp eval "echo get_permalink( $article );")"
# The server works as another user.
chmod -R a+rwX .
docker run --detach --name litespeed --network host --volume "$PWD:/var/www/vhosts/localhost/html" litespeedtech/openlitespeed:1.9.6-lsphp83@sha256:e5c2a4a49e837bc4a3804bff7426758f7395d801901f2215dc0177a7b3f45182 >/dev/null
trap 'docker rm --force litespeed >/dev/null' EXIT
for attempt in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15; do
	curl -sf -o /dev/null "$site/" && break
	sleep 2
done
ask() {
	curl -s -o page.html -D headers.txt -A 'Mozilla/5.0 (Windows NT 10.0) Firefox/145.0' "$1"
	head -n 1 headers.txt | grep -q ' 200' || { cat headers.txt; exit 1; }
}
from_cache() {
	grep -qi '^x-litespeed-cache: hit' headers.txt
}
for page in "$site/" "$address"; do
	ask "$page"
	ask "$page"
	from_cache || { echo "FAILED $page does not come from the cache"; cat headers.txt; exit 1; }
	echo "OK $page comes from the cache"
done
# Through the web server, because only there LiteSpeed hears of it.
mkdir -p wp-content/mu-plugins
cat > wp-content/mu-plugins/change.php <<'PHP'
<?php
add_action(
	'wp_ajax_nopriv_change',
	static function () {
		wp_update_post( array( 'ID' => (int) $_GET['article'], 'post_title' => 'Changed headline' ) );
		exit( 'changed' );
	}
);
PHP
curl -s "$site/wp-admin/admin-ajax.php?action=change&article=$article" | grep -q changed
for page in "$address" "$site/"; do
	ask "$page"
	grep -q 'Changed headline' page.html || { echo "FAILED $page shows the old headline"; cat headers.txt; exit 1; }
	echo "OK $page shows the change at once"
done
# Jobs that follow a change may clear the page once more.
for attempt in 1 2 3 4 5 6 7 8 9 10; do
	ask "$address"
	from_cache && break
	sleep 1
done
from_cache || { echo 'FAILED a changed page is not kept again'; cat headers.txt; exit 1; }
for attempt in 1 2 3; do
	curl -s -o /dev/null -D headers.txt "$site/newsroom/login"
	if from_cache; then
		echo 'FAILED the Newsroom comes from the cache'
		exit 1
	fi
done
echo 'OK the Newsroom is never kept'
rm -f page.html headers.txt
if grep -iE 'fatal|plugins/pressylo/|themes/pressylo-daily/' wp-content/debug.log 2>/dev/null; then
	exit 1
fi
