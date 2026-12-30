#!/bin/sh
# Pressylo in a network of websites: each has its own data, a new one works at
# once, and removing the plugin cleans all of them.
set -eu
cd site
tables() {
	wp db query "SHOW TABLES LIKE '$1%'" --skip-column-names | wc -l
}
wp plugin deactivate pressylo --quiet
wp core multisite-convert --title='Test network' --quiet
wp plugin activate pressylo --network --quiet
wp site create --slug=second --title='Second newspaper' --email=owner@example.com --quiet
second="$(wp site list --field=url | grep second)"
for site in "$(wp site list --field=url | head -n 1)" "$second"; do
	wp eval-file ../tools/wordpress/switch-modules-on.php --url="$site"
	wp pressylo run-action articles.create_article --user=1 --url="$site" --input='{"headline":"A bridge opens","content":"<p>Today.</p>"}' > /dev/null
	echo "OK an article at $site"
done
first_tables="$(tables wp_pressylo_)"
test "$first_tables" -gt 50
test "$first_tables" = "$(tables wp_2_pressylo_)"
echo "OK each website has its own $first_tables tables"
test "$(wp post list --post_type=post --post_status=any --name=a-bridge-opens --format=count --url="$second")" -le 1
wp eval 'foreach ( get_sites( array( "fields" => "ids" ) ) as $id ) { switch_to_blog( $id ); update_option( "pressylo_core", array( "delete_data" => true ) + get_option( "pressylo_core" ) ); restore_current_blog(); }'
wp plugin deactivate pressylo --network --quiet
wp plugin uninstall pressylo --quiet
test "$(tables wp_pressylo_)" = 0
test "$(tables wp_2_pressylo_)" = 0
echo 'OK everything was removed from both'
if [ -s wp-content/debug.log ]; then
	cat wp-content/debug.log
	exit 1
fi
