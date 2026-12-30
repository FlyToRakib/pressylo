<?php
/**
 * How one person likes the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kept with the person, so every device looks the same.
 */
final class UserPreferences {

	private const META_KEY = 'pressylo_preferences';

	/**
	 * Preferences of a person.
	 *
	 * @param int $user_id The person.
	 * @return array{color_mode: string, is_sidebar_small: bool, hidden_items: list<string>, item_order: list<string>, pinned_items: list<string>, open_groups: list<string>, hidden_columns: list<string>, seen_tours: list<string>, seen_version: string}
	 */
	public static function get( int $user_id ): array {
		$stored = get_user_option( self::META_KEY, $user_id );
		$stored = is_array( $stored ) ? $stored : array();
		$list   = static fn( string $name ): array => is_array( $stored[ $name ] ?? null ) ? array_values( array_filter( $stored[ $name ], 'is_string' ) ) : array();
		$mode   = $stored['color_mode'] ?? '';
		return array(
			'color_mode'       => in_array( $mode, array( 'light', 'dark' ), true ) ? $mode : 'system',
			'is_sidebar_small' => true === ( $stored['is_sidebar_small'] ?? false ),
			'hidden_items'     => $list( 'hidden_items' ),
			'item_order'       => $list( 'item_order' ),
			'pinned_items'     => $list( 'pinned_items' ),
			// A new person sees a short menu.
			'open_groups'      => isset( $stored['open_groups'] ) ? $list( 'open_groups' ) : array( 'overview', 'editorial' ),
			'hidden_columns'   => $list( 'hidden_columns' ),
			'seen_tours'       => $list( 'seen_tours' ),
			'seen_version'     => is_string( $stored['seen_version'] ?? null ) ? $stored['seen_version'] : '',
		);
	}

	/**
	 * Changes some preferences.
	 *
	 * @param int                  $user_id The person.
	 * @param array<string, mixed> $changes Checked values.
	 */
	public static function save( int $user_id, array $changes ): void {
		// One value for each website of a network.
		update_user_option( $user_id, self::META_KEY, $changes + self::get( $user_id ) );
	}

	/**
	 * Schema of all preferences.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$names = array(
			'type'        => 'array',
			'maxItems'    => 200,
			'uniqueItems' => true,
			'items'       => array(
				'type'      => 'string',
				'pattern'   => '^[a-z0-9_.-]+$',
				'maxLength' => 100,
			),
		);
		return array(
			'color_mode'       => array(
				'type' => 'string',
				'enum' => array( 'system', 'light', 'dark' ),
			),
			'is_sidebar_small' => array( 'type' => 'boolean' ),
			'hidden_items'     => $names,
			'item_order'       => $names,
			'pinned_items'     => $names,
			'open_groups'      => $names,
			'hidden_columns'   => $names,
			'seen_tours'       => $names,
			'seen_version'     => array(
				'type'      => 'string',
				'maxLength' => 20,
			),
		);
	}
}
