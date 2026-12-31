#!/bin/sh
# A website with one million articles: every list and page stays fast.
set -eu
cd site
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
wp config set WP_DEBUG false --raw --quiet
wp eval-file ../tools/wordpress/fill-articles.php "${1:-1000000}"
mkdir -p wp-content/mu-plugins
cp ../tools/wordpress/note-queries.php wp-content/mu-plugins/
PHP_CLI_SERVER_WORKERS=4 php -d opcache.enable_cli=1 -d display_errors=0 -d log_errors=1 -d error_log="$PWD/../server-errors.txt" -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
result=0
wp eval-file ../tools/wordpress/measure-articles.php "${GITHUB_STEP_SUMMARY:-size.md}" || result=$?
if [ -s ../server-errors.txt ]; then
	tail -n 20 ../server-errors.txt | cut -c1-600
	exit 1
fi
exit "$result"
