#!/bin/sh
# What readers may not see yet stands in no list, feed, sitemap or search, also
# not after it was public. On the site in ./site.
set -eu
cd site
address=http://127.0.0.1:8080
old="$(wp option get permalink_structure)"
wp rewrite structure '/%postname%/' --quiet
PHP_CLI_SERVER_WORKERS=2 php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; wp rewrite structure "$old" --quiet' EXIT
sleep 1

run() {
	wp pressylo run-action "$1" --user=1 --input="$2"
}
number() {
	sed -n "s/^    \"$1\": \([0-9]*\).*/\1/p" | head -n 1
}
write() {
	run articles.create_article "{\"headline\":\"$1\",\"content\":\"<!-- wp:paragraph --><p>Quetzal birds came to the river.</p><!-- /wp:paragraph -->\"$2}" | number id
}
version() {
	run articles.get_article "{\"article_id\":$1}" | number version
}
move() {
	run "articles.$1_article" "{\"article_id\":$2,\"version\":$(version "$2")$3}" > /dev/null
}
later="$(date -u -d '+2 days' +%Y-%m-%dT%H:%M:%SZ)"

# Each headline has one word that stands nowhere else.
write 'Zanzidraft waits' '' > /dev/null
write 'Zanziembargo waits' ",\"embargo_until\":\"$later\"" > /dev/null
move schedule "$(write 'Zanziplan waits' '')" ",\"publish_at\":\"$later\""
public="$(write 'Zanzipublic is here' '')"
move publish "$public" ''

sitemap="$(curl -s "$address/wp-sitemap.xml" | grep -o 'http[^<]*posts-post-1.xml' | head -n 1)"
# The search word is not the one that is looked for: pages repeat it.
places="/ /feed/ /feed/atom/ /?s=quetzal /?s=quetzal&feed=rss2 /news-sitemap.xml ${sitemap#"$address"} /wp-json/wp/v2/posts?search=quetzal /wp-json/wp/v2/search?search=quetzal /category/uncategorized/ /$(date -u +%Y/%m)/ /latest/"
look() {
	for place in $places; do
		curl -sL "$address$place" | tr 'A-Z' 'a-z' > hidden.html
		if grep -qE "$1" hidden.html; then
			echo "FAILED $place shows $(grep -oE "$1" hidden.html | head -n 1)"
			exit 1
		fi
	done
}
for place in / /feed/ '/?s=quetzal' /news-sitemap.xml "${sitemap#"$address"}" '/wp-json/wp/v2/posts?search=quetzal'; do
	curl -sL "$address$place" | grep -qi 'zanzipublic' || { echo "FAILED $place does not show what is public"; exit 1; }
done
echo 'OK what is public can be found'
look 'zanzi(draft|embargo|plan)'
echo 'OK a draft, an embargo and a plan are nowhere'
move unpublish "$public" ''
look 'zanzi'
echo 'OK what was taken down is nowhere'
test "$(curl -s -o /dev/null -w '%{http_code}' "$address/?p=$public")" != 200
rm hidden.html

# The website pays for the plugin on every page, so it has a limit.
mkdir -p wp-content/mu-plugins
bytes="$(wp eval '
	$used = static function ( bool $with ): int {
		$url = add_query_arg( "pressylo-probe", $with ? 1 : 0, home_url( "/" ) );
		return (int) wp_remote_retrieve_header( wp_remote_get( $url ), "x-memory" );
	};
	file_put_contents( WPMU_PLUGIN_DIR . "/probe.php", "<?php if ( isset( \$_GET[\"pressylo-probe\"] ) ) { if ( ! \$_GET[\"pressylo-probe\"] ) { add_filter( \"option_active_plugins\", fn( \$all ) => array_diff( \$all, array( \"pressylo/pressylo.php\" ) ) ); } add_action( \"wp_loaded\", function () { header( \"X-Memory: \" . memory_get_usage() ); exit; }, 99 ); }" );
	$used( true );
	$used( false );
	echo $used( true ) - $used( false );
	unlink( WPMU_PLUGIN_DIR . "/probe.php" );
')"
echo "The plugin needs $((bytes / 1024)) kB of memory when it starts"
test "$bytes" -gt 100000
test "$bytes" -lt 8388608
