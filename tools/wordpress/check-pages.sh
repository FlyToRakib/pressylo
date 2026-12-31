#!/bin/sh
# Opens the main pages, looks for errors, then removes the plugin again.
set -eu
cd site
wp server --host=127.0.0.1 --port=8080 >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
for attempt in 1 2 3 4 5 6 7 8 9 10; do
	curl -sf -o /dev/null http://127.0.0.1:8080/ && break
	sleep 1
done
for page in / '/?p=1' '/?s=hello' '/?cat=1' '/?author=1'; do
	curl -sfL -o page.html "http://127.0.0.1:8080$page"
	grep -q 'id="content"' page.html
	grep -q '</html>' page.html
	echo "OK $page"
done
for feed in '/?feed=rss2' '/?feed=atom' '/?feed=rss2&cat=1' '/?feed=comments-rss2'; do
	if ! curl -sfL -o feed.xml "http://127.0.0.1:8080$feed" || ! grep -qE '</(rss|feed)>' feed.xml; then
		echo "FAILED $feed"
		curl -sL "http://127.0.0.1:8080$feed" | tail -c 600
		cat wp-content/debug.log 2>/dev/null
		exit 1
	fi
	echo "OK $feed"
done
test "$(curl -s -o /dev/null -w '%{http_code}' 'http://127.0.0.1:8080/?p=999999')" = 404
echo 'OK not found page'
wp eval 'if ( ! did_action( "pressylo_loaded" ) ) { WP_CLI::error( "Pressylo did not start." ); }'
wp plugin deactivate pressylo
curl -sf -o /dev/null http://127.0.0.1:8080/
wp plugin uninstall pressylo
curl -sf -o /dev/null http://127.0.0.1:8080/
echo 'OK theme without the plugin'
test -n "$(wp db query "SHOW TABLES LIKE '%pressylo_audit_log_entries'" --skip-column-names)"
echo 'OK data stays when nobody chose otherwise'
wp plugin install ../dist/pressylo.zip --activate
# Two old habits of WordPress itself that PHP 8.6 announces. Everything else counts.
if grep -vE 'PHP Deprecated:  (Function spl_object_hash\(\) .*/wp-includes/plugin\.php|Returning a value from a constructor .*/wp-includes/pomo/streams\.php) on line' wp-content/debug.log 2>/dev/null | grep . | head -n 100 | tee errors.txt | grep -q .; then
	cat errors.txt
	exit 1
fi
echo 'OK no notice and no error'
