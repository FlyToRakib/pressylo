<?php
/**
 * What the server needs before Pressylo starts.
 *
 * @package Pressylo
 */

namespace Pressylo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks WordPress, PHP, the database and PHP extensions.
 *
 * WordPress checks the first two only when a plugin is activated. A host can
 * change PHP later, so they are checked on every start. This file uses no
 * modern syntax: old PHP must be able to read it and show the notice.
 */
final class Requirements {

	const MINIMUM_WORDPRESS_VERSION = '7.0';
	const MINIMUM_PHP_VERSION       = '8.3';
	const MINIMUM_MYSQL_VERSION     = '5.7';
	const MINIMUM_MARIADB_VERSION   = '10.3';

	/**
	 * Extensions Pressylo cannot work without. Sodium is not listed, because
	 * WordPress brings its own copy.
	 */
	const REQUIRED_EXTENSIONS = array( 'fileinfo', 'json', 'mbstring', 'openssl', 'zlib' );

	/**
	 * Whether Pressylo can start.
	 *
	 * @return bool
	 */
	public static function are_met() {
		return array() === self::get_unmet_messages();
	}

	/**
	 * One sentence for each requirement that is not met.
	 *
	 * @return string[]
	 */
	public static function get_unmet_messages() {
		global $wpdb;

		return self::find_unmet( PHP_VERSION, get_bloginfo( 'version' ), (string) $wpdb->db_server_info(), get_loaded_extensions() );
	}

	/**
	 * Compares one server with the requirements.
	 *
	 * @param string   $php_version        Version of PHP.
	 * @param string   $wordpress_version  Version of WordPress.
	 * @param string   $database_info      What the database server says about itself.
	 * @param string[] $loaded_extensions  PHP extensions that are switched on.
	 * @return string[]
	 */
	public static function find_unmet( $php_version, $wordpress_version, $database_info, $loaded_extensions ) {
		$messages = array();

		if ( version_compare( $php_version, self::MINIMUM_PHP_VERSION, '<' ) ) {
			/* translators: 1: needed PHP version, 2: PHP version of this server. */
			$messages[] = sprintf( __( 'PHP %1$s or newer is needed. This server has %2$s.', 'pressylo' ), self::MINIMUM_PHP_VERSION, $php_version );
		}

		if ( version_compare( $wordpress_version, self::MINIMUM_WORDPRESS_VERSION, '<' ) ) {
			/* translators: 1: needed WordPress version, 2: WordPress version of this site. */
			$messages[] = sprintf( __( 'WordPress %1$s or newer is needed. This site has %2$s.', 'pressylo' ), self::MINIMUM_WORDPRESS_VERSION, $wordpress_version );
		}

		$is_mariadb       = false !== stripos( $database_info, 'mariadb' );
		$database_name    = $is_mariadb ? 'MariaDB' : 'MySQL';
		$minimum_version  = $is_mariadb ? self::MINIMUM_MARIADB_VERSION : self::MINIMUM_MYSQL_VERSION;
		$database_version = self::read_database_version( $database_info );
		if ( '' !== $database_version && version_compare( $database_version, $minimum_version, '<' ) ) {
			/* translators: 1: name of the database, 2: needed version, 3: version of this server. */
			$messages[] = sprintf( __( '%1$s %2$s or newer is needed. This server has %3$s.', 'pressylo' ), $database_name, $minimum_version, $database_version );
		}

		$missing_extensions = array_diff( self::REQUIRED_EXTENSIONS, array_map( 'strtolower', $loaded_extensions ) );
		if ( $missing_extensions ) {
			/* translators: %s: names of PHP extensions, separated by commas. */
			$messages[] = sprintf( __( 'These PHP extensions are missing: %s. Ask your hosting company to switch them on.', 'pressylo' ), implode( ', ', $missing_extensions ) );
		}

		return $messages;
	}

	/**
	 * The version number inside the server's own description.
	 *
	 * Older MariaDB servers put "5.5.5-" in front of their real version.
	 *
	 * @param string $database_info What the database server says about itself.
	 * @return string Empty when there is none.
	 */
	private static function read_database_version( $database_info ) {
		$info = preg_replace( '/^5\.5\.5-(?=\d)/', '', $database_info );

		return preg_match( '/\d+(\.\d+)+/', (string) $info, $found ) ? $found[0] : '';
	}

	/**
	 * Tells people who can manage plugins why Pressylo did not start.
	 *
	 * @return void
	 */
	public static function render_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Pressylo cannot start on this server.', 'pressylo' ) . '</strong></p><ul>';
		foreach ( self::get_unmet_messages() as $message ) {
			echo '<li>' . esc_html( $message ) . '</li>';
		}
		echo '</ul></div>';
	}
}
