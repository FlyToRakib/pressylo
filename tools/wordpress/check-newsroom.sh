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
wp user create nila nila@example.com --user_pass="$PRESSYLO_TEST_PASSWORD" --display_name='Nila Roy' --role=pressylo_reader --quiet
mkdir -p wp-content/mu-plugins
cp ../tools/wordpress/pretend-ai.php wp-content/mu-plugins/
wp eval-file ../tools/wordpress/add-visits.php
wp eval-file ../tools/wordpress/add-newsletters.php
wp eval-file ../tools/wordpress/add-reader-parts.php
wp eval-file ../tools/wordpress/add-connections.php
wp eval-file ../tools/wordpress/add-ai.php
wp eval-file ../tools/wordpress/add-epaper.php
wp eval-file ../tools/wordpress/add-classifieds.php
# Photocards of every design, to look at.
mkdir -p ../test-results/screens/photocards
photos="$(wp media import ../plugin/samples/picture-river.jpg ../plugin/samples/picture-market.jpg ../plugin/samples/portrait-1.jpg --porcelain | tr '\n' ' ')"
# shellcheck disable=SC2086 # Three ids.
wp eval-file ../tools/wordpress/draw-photocards.php $photos ../test-results/screens/photocards
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
cd ..
result=0
# Before a release all ways of work are also done on a phone, on a site of their own.
if [ "${PRESSYLO_DEVICE:-}" = phone ]; then
	npm run test:browser -- --project=sign-in || result=$?
else
	npm run test:browser -- --project=light --project=dark --project=phone || result=$?
fi
npm run test:browser -- --project=work --workers=1 --output=test-results/work-traces || result=$?
# Before a release also from right to left.
if [ -n "${PRESSYLO_BROWSER:-}" ]; then
	(cd site && wp language core install ar --quiet && wp user meta update anna locale ar --quiet)
	PRESSYLO_PICTURES=arabic- npm run test:browser -- --no-deps --project=light --project=phone --output=test-results/arabic-traces || result=$?
fi
# Two requests at once may both save the list of WordPress's own timed tasks.
# The second one finds nothing to do, and WordPress writes that down. For our
# own tasks it still counts as an error.
if grep -vP 'event error for hook: (?!pressylo|action_scheduler)\w+, Error code: could_not_set' site/wp-content/debug.log 2>/dev/null | grep -q .; then
	cat site/wp-content/debug.log
	exit 1
fi
exit "$result"
