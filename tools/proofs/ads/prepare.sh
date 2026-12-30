#!/bin/sh
# Starts the website with one cache plugin: LiteSpeed Cache on a LiteSpeed
# server, the others on the small server of PHP.
set -eu
plugin="$1"
umask 0
cd site
mkdir -p wp-content/mu-plugins
cp ../tools/proofs/ads/page-number.php wp-content/mu-plugins/
wp config delete WP_DEBUG_LOG --quiet
wp rewrite structure '/%category%/%post_id%/%postname%/' --quiet
wp eval-file ../tools/proofs/ads/prepare.php > ../campaigns.json
if [ "$plugin" = 'litespeed-cache' ]; then
	wp option update siteurl http://127.0.0.1 --quiet
	wp option update home http://127.0.0.1 --quiet
fi
wp plugin install "$plugin" --activate
case "$plugin" in
	litespeed-cache)
		wp litespeed-option set cache true
		chmod -R a+rwX .
		docker run -d --name web --network host -v "$PWD:/var/www/vhosts/localhost/html" "$LITESPEED_IMAGE"
		;;
	w3-total-cache)
		wp w3-total-cache option set pgcache.enabled true --type=boolean
		wp w3-total-cache option set pgcache.engine file
		wp w3-total-cache fix_environment
		wp config set WP_CACHE true --raw
		;;
	wp-super-cache)
		wp config set WP_CACHE true --raw
		wp config set WPCACHEHOME "$PWD/wp-content/plugins/wp-super-cache/"
		wp eval 'wp_cache_verify_cache_dir(); wp_cache_verify_config_file(); wp_cache_create_advanced_cache(); wp_cache_enable(); wp_super_cache_enable();'
		;;
esac
if [ "$plugin" != 'litespeed-cache' ]; then
	PHP_CLI_SERVER_WORKERS=6 nohup php -S 127.0.0.1:8080 -t . ../tools/wordpress/router.php > ../server.log 2>&1 &
fi
sleep 5
