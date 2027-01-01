<?php
/**
 * Looks at the server and the other plugins.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each question answers with sentences for the owner. None means that all is well.
 */
final class ServerHealth {

	/**
	 * Last day with security repairs, by version. The oldest comes first.
	 */
	private const LAST_DAYS = array(
		'PHP'     => array(
			'8.3' => '2027-12-31',
			'8.4' => '2028-12-31',
			'8.5' => '2029-12-31',
		),
		'MySQL'   => array(
			'8.0' => '2026-04-30',
			'8.4' => '2032-04-30',
		),
		'MariaDB' => array(
			'10.6'  => '2026-07-06',
			'10.11' => '2028-02-16',
			'11.4'  => '2029-05-29',
			'11.8'  => '2028-06-04',
		),
	);

	private const LEAST_SPACE = 500 * MB_IN_BYTES;

	/**
	 * Folders of plugins that close the way between the Newsroom and the server.
	 */
	private const CLOSING_PLUGINS = array( 'disable-json-api', 'disable-wp-rest-api', 'disable-rest-api-and-require-jwt-oauth-authentication' );

	/**
	 * Folders of plugins that show authors as well.
	 */
	private const AUTHOR_PLUGINS = array( 'co-authors-plus', 'publishpress-authors', 'molongui-authorship' );

	/**
	 * Plugins that keep copies of the website. Copies of the host are not seen.
	 */
	private const BACKUP_PLUGINS = array( 'updraftplus', 'backwpup', 'duplicator', 'jetpack', 'jetpack-backup', 'blogvault-real-time-backup', 'wpvivid-backuprestore', 'all-in-one-wp-migration', 'backup-backup', 'solid-backups' );

	/**
	 * Programs that get no more security repairs.
	 *
	 * @return list<string>
	 */
	public static function find_old_versions(): array {
		global $wpdb;
		$server   = (string) $wpdb->db_server_info();
		$is_maria = false !== stripos( $server, 'mariadb' );
		// MariaDB can write a number of MySQL before its own.
		$has_own = $is_maria && 1 === preg_match( '/(\d+\.\d+)\.\d+-MariaDB/i', $server, $found );
		if ( ! $has_own ) {
			preg_match( '/^(\d+\.\d+)/', $server, $found );
		}
		return array_values(
			array_filter(
				array(
					self::check_version( 'PHP', PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, gmdate( 'Y-m-d' ) ),
					self::check_version( $is_maria ? 'MariaDB' : 'MySQL', $found[1] ?? '', gmdate( 'Y-m-d' ) ),
				)
			)
		);
	}

	/**
	 * Whether a version is too old on a day.
	 *
	 * @param string $program Name of the program.
	 * @param string $version First two numbers. Empty when it is not known.
	 * @param string $today   The day.
	 * @return string Empty when it still gets repairs, or when we do not know it.
	 */
	public static function check_version( string $program, string $version, string $today ): string {
		$known  = self::LAST_DAYS[ $program ];
		$is_old = isset( $known[ $version ] ) ? $known[ $version ] < $today : version_compare( $version, (string) array_key_first( $known ), '<' );
		if ( '' === $version || ! $is_old ) {
			return '';
		}
		$good = array_keys( array_filter( $known, static fn( string $day ): bool => $day >= $today ) );
		/* translators: 1: name and number of a version, 2: another number. */
		return sprintf( __( '%1$s gets no more security repairs. Ask your hosting company for version %2$s.', 'pressylo' ), "{$program} {$version}", (string) end( $good ) );
	}

	/**
	 * A newer WordPress that is ready.
	 *
	 * @return list<string>
	 */
	public static function find_core_update(): array {
		$state = get_site_transient( 'update_core' );
		$first = is_object( $state ) && is_array( $state->updates ?? null ) ? $state->updates[0] ?? null : null;
		/* translators: %s: number of a version. */
		return is_object( $first ) && 'upgrade' === ( $first->response ?? '' ) ? array( sprintf( __( 'WordPress %s is ready. Only the newest version surely gets all security repairs. Make a copy of the website, then update.', 'pressylo' ), (string) ( $first->current ?? '' ) ) ) : array();
	}

	/**
	 * Whether there is room for new pictures.
	 *
	 * @return list<string>
	 */
	public static function find_space_problem(): array {
		$folder = wp_upload_dir( null, false )['basedir'];
		// Some hosts forbid the question.
		$free = function_exists( 'disk_free_space' ) && is_dir( $folder ) ? @disk_free_space( $folder ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- No answer is an answer.
		/* translators: %s: for example "120 MB". */
		return false !== $free && $free < self::LEAST_SPACE ? array( sprintf( __( 'Only %s are free on the server. Soon no pictures can be added. Ask your hosting company for more space.', 'pressylo' ), (string) size_format( $free ) ) ) : array();
	}

	/**
	 * Whether addresses can be read by people.
	 *
	 * @return list<string>
	 */
	public static function find_address_problem(): array {
		return '' === (string) get_option( 'permalink_structure' ) ? array( __( 'Addresses of articles are only numbers. Choose a readable form in the settings, "Addresses".', 'pressylo' ) ) : array();
	}

	/**
	 * Plugins that work against us.
	 *
	 * @return list<string>
	 */
	public static function find_conflicts(): array {
		$plugins  = self::get_plugin_folders();
		$problems = array();
		$closing  = array_intersect( self::CLOSING_PLUGINS, $plugins );
		$authors  = array_intersect( self::AUTHOR_PLUGINS, $plugins );
		if ( $closing ) {
			/* translators: %s: names of plugins. */
			$problems[] = sprintf( __( 'This plugin can cut the Newsroom off from the server: %s. Switch it off.', 'pressylo' ), implode( ', ', $closing ) );
		}
		if ( $authors ) {
			/* translators: %s: names of plugins. */
			$problems[] = sprintf( __( 'This plugin also shows authors, so names can appear two times: %s. Authors are part of Pressylo, switch it off.', 'pressylo' ), implode( ', ', $authors ) );
		}
		return $problems;
	}

	/**
	 * Whether a plugin keeps copies of the website.
	 */
	public static function has_backup_plugin(): bool {
		return array() !== array_intersect( self::BACKUP_PLUGINS, self::get_plugin_folders() );
	}

	/**
	 * Templates in a child theme that were copied from an older one. Each
	 * template of a theme that is made for this has a line "@version".
	 *
	 * @return list<string>
	 */
	public static function find_old_templates(): array {
		if ( ! is_child_theme() ) {
			return array();
		}
		$read = static function ( string $file ): string {
			$head = is_file( $file ) ? (string) file_get_contents( $file, false, null, 0, 2048 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of a theme on this server.
			return 1 === preg_match( '~@version\s+([0-9][0-9A-Za-z.-]*)~', $head, $found ) ? $found[1] : '';
		};
		$old  = array();
		foreach ( wp_get_theme()->get_files( 'php', 4 ) as $name => $file ) {
			$ours = $read( get_template_directory() . "/{$name}" );
			if ( '' !== $ours && version_compare( $read( $file ), $ours, '<' ) ) {
				$old[] = $name;
			}
		}
		/* translators: %s: names of files. */
		return $old ? array( sprintf( __( 'These files of your child theme were copied from an older version: %s. Compare them with the files of the theme, and take over what has changed.', 'pressylo' ), implode( ', ', $old ) ) ) : array();
	}

	/**
	 * A reminder when nobody seems to keep copies.
	 *
	 * @return list<string>
	 */
	public static function find_backup_advice(): array {
		return self::has_backup_plugin() ? array() : array( __( 'We see no sign of a backup. Perhaps your hosting company keeps copies: ask, or install a plugin for it. Pressylo makes none.', 'pressylo' ) );
	}

	/**
	 * Below the update of Pressylo in the list of plugins.
	 */
	public static function show_update_reminder(): void {
		echo ' ' . esc_html( self::has_backup_plugin() ? __( 'Make a fresh copy of the website before a large update.', 'pressylo' ) : __( 'We see no sign of a backup. Make a copy of the website before this update.', 'pressylo' ) );
	}

	/**
	 * Folders of the plugins that are on.
	 *
	 * @return list<string>
	 */
	private static function get_plugin_folders(): array {
		return array_values( array_map( static fn( mixed $file ): string => explode( '/', (string) $file )[0], (array) get_option( 'active_plugins', array() ) ) );
	}
}
