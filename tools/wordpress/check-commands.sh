#!/bin/sh
# Commands, key replacement and removal of all data, on the site in ./site.
set -eu
cd site
wp pressylo update-database
wp pressylo run-jobs
wp pressylo run-action platform.get_health --user=1 | grep -q platform.database
if wp pressylo run-action platform.get_health 2>/dev/null; then echo 'A stranger was not refused.'; exit 1; fi
echo 'OK commands'

encrypt='echo \Pressylo\Core\Plugin::get_container()->get( \Pressylo\Platform\Crypto\Encryptor::class )->encrypt( "a secret", "test" );'
value="$(wp eval "$encrypt")"
read_value="echo \\Pressylo\\Core\\Plugin::get_container()->get( \\Pressylo\\Platform\\Crypto\\Encryptor::class )->decrypt( '$value', 'test' );"
wp config set PRESSYLO_ENCRYPTION_KEY "$(openssl rand -hex 32)" --quiet
test "$(wp eval "$read_value")" = 'a secret'
new="$(wp eval "$encrypt")"
test "$(echo "$value" | cut -d. -f2)" != "$(echo "$new" | cut -d. -f2)"
echo 'OK the key moved from the database to wp-config.php'
wp config set PRESSYLO_ENCRYPTION_KEY_OLD "$(wp config get PRESSYLO_ENCRYPTION_KEY)" --quiet
wp config set PRESSYLO_ENCRYPTION_KEY "$(openssl rand -hex 32)" --quiet
test "$(wp eval "echo \\Pressylo\\Core\\Plugin::get_container()->get( \\Pressylo\\Platform\\Crypto\\Encryptor::class )->decrypt( '$new', 'test' );")" = 'a secret'
echo 'OK a key was replaced by another one'

wp eval 'update_option( "pressylo_core", array( "delete_data" => true ) + get_option( "pressylo_core" ) );'
wp plugin deactivate pressylo --quiet
wp eval 'set_transient( "pressylo_test", 1, 100 ); update_user_meta( 1, "pressylo_known_devices", array( "x" ) );'
wp plugin uninstall pressylo --quiet
test -z "$(wp db query "SHOW TABLES LIKE '%pressylo%'" --skip-column-names)"
test -z "$(wp option list --search='pressylo*' --field=option_name)"
# The options of a theme belong to the theme.
left="$(wp db query "SELECT meta_key FROM wp_usermeta WHERE meta_key LIKE '%pressylo%' UNION SELECT meta_key FROM wp_postmeta WHERE meta_key LIKE '%pressylo%' UNION SELECT meta_key FROM wp_termmeta WHERE meta_key LIKE '%pressylo%' UNION SELECT meta_key FROM wp_commentmeta WHERE meta_key LIKE '%pressylo%' UNION SELECT option_name FROM wp_options WHERE option_name LIKE '%pressylo%' AND option_name NOT LIKE 'theme_mods_%'" --skip-column-names)"
if [ -n "$left" ]; then echo "This was not removed: $left"; exit 1; fi
test -z "$(wp role list --field=role | grep pressylo)"
echo 'OK everything was removed as chosen'
if [ -s wp-content/debug.log ]; then
	cat wp-content/debug.log
	exit 1
fi
