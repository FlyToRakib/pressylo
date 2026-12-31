#!/bin/sh
# Opens the website in a real browser with the sample newspaper: theme and
# plugin together, the theme alone, the plugin with another theme, and Bangla.
# Pictures of all pages are kept in test-results/screens.
set -eu
cd site
remove_samples='$sample = Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\FrontPage\SampleNewspaper::class ); while ( $sample->remove( 50 ) > 0 );'
wp rewrite structure '/%postname%/' --quiet
wp eval 'Pressylo\Core\Plugin::get_container()->get( Pressylo\Modules\Articles\SiteAddresses::class )->choose_for_new_site();'
test "$(wp option get permalink_structure)" = '/%category%/%post_id%/%postname%/'
echo 'OK a new website gets our addresses'
wp eval-file ../tools/wordpress/add-samples.php
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
sleep 1
result=0

look() {
	wp eval-file ../tools/wordpress/list-addresses.php > ../test-addresses.json
	(cd .. && PRESSYLO_STATE="$1" npx playwright test --config tests/website/playwright.config.mjs --output="test-results/$1-traces") || result=$?
}

# Caches may keep public pages for a minute, and never a private one.
says() {
	curl -s -o /dev/null -D - "http://127.0.0.1:8080$1" | grep -i '^cache-control' | tail -n 1
}
says / | grep -q 's-maxage=60'
for private in '/newsroom/login' '/?s=ferry' '/account/'; do
	says "$private" | grep -q 'no-store'
done
echo 'OK caches keep only public pages'

# An address with a wrong section or wrong words leads to the right one.
article="$(wp eval 'echo get_permalink( get_posts( "numberposts=1&orderby=ID&order=ASC&category_name=national" )[0] );')"
number="$(echo "$article" | sed 's#.*/\([0-9][0-9]*\)/.*#\1#')"
for wrong in "/?p=$number" "/world/$number/" "/national/$number/other-words/"; do
	test "$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "http://127.0.0.1:8080$wrong")" = "301 $article"
	echo "OK $wrong leads to the article"
done

# Breaking news and special coverage, as editors make them.
run() {
	wp pressylo run-action "$1" --user=1 --input="$2"
}
run front_page.update_breaking_bar "{\"version\":0,\"items\":[{\"article_id\":$number},{\"text\":\"Schools stay closed today\"}]}" > /dev/null
articles="$(wp post list --post_status=publish --posts_per_page=5 --format=ids | tr ' ' ',')"
coverage="$(run coverage.create_coverage_package '{"title":"Election","introduction":"Everything about the vote."}' | sed -n 's/^    "id": \([0-9]*\).*/\1/p')"
run coverage.update_coverage_package "{\"coverage_id\":$coverage,\"version\":1,\"article_ids\":[$articles]}" > /dev/null
run coverage.publish_coverage_package "{\"coverage_id\":$coverage,\"version\":2}" > /dev/null

wp eval-file ../tools/wordpress/add-block-page.php
wp eval-file ../tools/wordpress/add-newsletters.php
wp eval-file ../tools/wordpress/add-reader-parts.php
wp eval-file ../tools/wordpress/add-epaper.php
wp eval-file ../tools/wordpress/add-classifieds.php

look both
for layout in broadsheet magazine local; do
	wp theme mod set front_page_layout "$layout" --quiet
	PRESSYLO_PAGES=front look "$layout"
done
wp theme mod remove front_page_layout --quiet

# All places filled with ads.
wp eval-file ../tools/wordpress/add-ads.php
PRESSYLO_PAGES=front,section,topic,article,opinion,gallery,review,fact_check,live,author,search,latest look ads
run advertising.end_campaign '{"campaign_id":1,"version":2}' > /dev/null

# The child theme of the developer guide, exactly as it stands there.
node ../tools/wordpress/write-child-theme.mjs ../docs/developer-guide.md wp-content/themes/my-newspaper
wp theme mod set color_mode dark --quiet
wp theme activate my-newspaper --quiet
test "$(wp eval 'echo get_theme_mod( "color_mode" );')" = 'dark'
wp theme mod set front_page_layout my_newspaper_weekend --quiet
PRESSYLO_PAGES=front,article,section look child
curl -s http://127.0.0.1:8080/ > child.html
grep -q 'my-newspaper-zone--lead_story' child.html
grep -q 'my-newspaper/style.css' child.html
rm child.html
echo 'OK the child theme of the developer guide works'
wp theme activate pressylo-daily --quiet
wp theme mod remove color_mode --quiet
wp theme activate twentytwentyfive --quiet
look plugin
wp theme activate pressylo-daily --quiet
wp plugin deactivate pressylo --quiet
wp rewrite flush --quiet
look theme
wp plugin activate pressylo --quiet
wp post delete "$(wp post list --post_type=page --name=news-blocks --format=ids)" --force --quiet
wp eval "$remove_samples"
wp language core install bn_BD --activate --quiet
wp eval-file ../tools/wordpress/add-samples.php
wp rewrite flush --quiet
look bangla
# Before a release also from right to left.
if [ -n "${PRESSYLO_BROWSER:-}" ]; then
	wp language core install ar --activate --quiet
	look arabic
fi
# Two requests at the same moment both want to set the clock of WordPress. The second one says so.
if grep -v 'could_not_set' wp-content/debug.log 2>/dev/null | grep -q .; then
	cat wp-content/debug.log
	exit 1
fi
exit "$result"
