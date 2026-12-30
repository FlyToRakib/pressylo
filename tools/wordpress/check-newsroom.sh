#!/bin/sh
# Opens the Newsroom in a real browser: every screen on a computer and a phone,
# light and dark. Pictures of all screens are kept in test-results/screens.
set -eu
cd site
wp rewrite structure '/%postname%/' --quiet
wp language core install bn_BD --quiet
PRESSYLO_TEST_PASSWORD="$(openssl rand -hex 16)"
export PRESSYLO_TEST_PASSWORD
for person in anna rafi; do
	wp user create "$person" "$person@example.com" --user_pass="$PRESSYLO_TEST_PASSWORD" --display_name="$person" --quiet
done
wp user update anna --display_name='Anna Rahman' --role=pressylo_owner --quiet
wp user update rafi --display_name='Rafi Islam' --role=pressylo_reporter --quiet
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
cd ..
result=0
npm run test:browser -- --project=light --project=dark --project=phone || result=$?
npm run test:browser -- --project=work --workers=1 --output=../../test-results/work-traces || result=$?
if [ -s site/wp-content/debug.log ]; then
	cat site/wp-content/debug.log
	exit 1
fi
exit "$result"
