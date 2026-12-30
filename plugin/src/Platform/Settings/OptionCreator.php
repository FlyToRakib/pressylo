<?php
/**
 * Creates options of WordPress safely.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use Pressylo\Platform\Data\DatabaseException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The function add_option() replaces the value when another request has created
 * the option a moment before. Here the first value always stays.
 */
final class OptionCreator {

	/**
	 * Creates an option that is not loaded on each page, unless it exists.
	 * Afterwards get_option() gives the newest saved value. In a transaction
	 * nobody else can change it until the end.
	 *
	 * @param string $option Its name.
	 * @param mixed  $value  First value.
	 * @throws DatabaseException When the row is not available. The transaction must be repeated then.
	 */
	public static function create_if_missing( string $option, mixed $value ): void {
		global $wpdb;
		$was_silent = $wpdb->suppress_errors();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no function for this. The cache is renewed below.
		// The last part changes nothing. It locks an existing row at once for writing, else two requests could wait for each other.
		$is_saved = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s) ON DUPLICATE KEY UPDATE option_name = option_name', $wpdb->options, $option, maybe_serialize( $value ), 'off' ) );
		// A normal query in a transaction may show an older value. This one never does.
		$saved_value = false === $is_saved ? null : $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s FOR UPDATE', $wpdb->options, $option ) );
		// phpcs:enable
		$wpdb->suppress_errors( $was_silent );
		if ( '' !== $wpdb->last_error ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Never shown: see DatabaseException.
			throw new DatabaseException( $wpdb->last_error, $wpdb->dbh instanceof \mysqli ? $wpdb->dbh->errno : 0 );
		}
		wp_cache_delete( 'notoptions', 'options' );
		if ( null === $saved_value ) {
			wp_cache_delete( $option, 'options' );
		} else {
			wp_cache_set( $option, $saved_value, 'options' );
		}
	}
}
