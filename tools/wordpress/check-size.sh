#!/bin/sh
# A website with one million articles: every list and page stays fast.
set -eu
cd site
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
wp config set WP_DEBUG false --raw --quiet
wp eval-file ../tools/wordpress/fill-articles.php "${1:-1000000}"
PHP_CLI_SERVER_WORKERS=4 php -d opcache.enable_cli=1 -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
wp eval-file ../tools/wordpress/measure-articles.php "${GITHUB_STEP_SUMMARY:-size.md}"
