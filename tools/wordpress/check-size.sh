#!/bin/sh
# A very large website: every list and page stays fast. "articles" has one
# million of them, "people" has the staff, readers, devices, campaigns and the
# audit log of many years.
set -eu
what="${1:-articles}"
report="${GITHUB_STEP_SUMMARY:-size.md}"
cd site
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
# Test data arrives faster. The memory is that of a server for so many rows.
wp db query 'SET GLOBAL innodb_buffer_pool_size = 4294967296; SET GLOBAL innodb_flush_log_at_trx_commit = 0;'
if [ "$what" = people ]; then
	wp eval-file ../tools/wordpress/add-samples.php
	wp eval-file ../tools/wordpress/add-newsletters.php
	wp eval-file ../tools/wordpress/add-ads.php
fi
wp config set WP_DEBUG false --raw --quiet
wp eval-file "../tools/wordpress/fill-$what.php" "${2:-$([ "$what" = people ] && echo 10000000 || echo 1000000)}"
mkdir -p wp-content/mu-plugins
cp ../tools/wordpress/note-queries.php wp-content/mu-plugins/
PHP_CLI_SERVER_WORKERS=4 php -d opcache.enable_cli=1 -d display_errors=0 -d log_errors=1 -d error_log="$PWD/../server-errors.txt" -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
result=0
wp eval-file ../tools/wordpress/measure-site.php "$what" "$report" || result=$?
if [ "$what" = articles ]; then
	wp plugin install redis-cache --activate --quiet
	wp redis enable
	wp eval-file ../tools/wordpress/count-queries.php "$report" || result=$?
fi
if [ -s ../server-errors.txt ]; then
	tail -n 20 ../server-errors.txt | cut -c1-600
	exit 1
fi
exit "$result"
