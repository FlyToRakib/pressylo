<?php
/**
 * Which accounts belong to the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps roles as text, so finding the few people of the staff among
 * hundreds of thousands of readers takes seconds. This list is kept, and made
 * again as soon as somebody of the staff gets or loses a role.
 */
final class StaffIds {

	private const KEPT = 'pressylo_staff_ids';

	/**
	 * What is needed.
	 *
	 * @param Database $database Finds them.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Everybody with a role of the staff, also when it has ended.
	 *
	 * @return list<int> Never empty, because WordPress would not limit a search then.
	 */
	public function get(): array {
		// A change that is not saved yet must count here, and nowhere else.
		$kept = $this->database->is_in_transaction() ? false : get_transient( self::KEPT );
		if ( is_array( $kept ) ) {
			return array_values( array_map( 'intval', $kept ) );
		}
		global $wpdb;
		$rows = $this->database->select_rows(
			'SELECT user_id FROM %i WHERE meta_key = %s AND ( meta_value LIKE %s OR REPLACE( meta_value, %s, %s ) LIKE %s ) ORDER BY user_id',
			array( $wpdb->usermeta, self::get_meta_key(), '%"administrator"%', '"' . Role::PREFIX . DefaultRoles::READER . '"', '', '%"' . $wpdb->esc_like( Role::PREFIX ) . '%' )
		);
		$ids  = array_map( 'intval', array_column( $rows, 'user_id' ) );
		$ids  = $ids ? $ids : array( 0 );
		if ( ! $this->database->is_in_transaction() ) {
			set_transient( self::KEPT, $ids, 10 * MINUTE_IN_SECONDS );
		}
		return $ids;
	}

	/**
	 * Listens for changed roles, wherever they are changed.
	 */
	public function start(): void {
		$forget = function ( mixed $meta_id, int $user_id, string $key, mixed $value ): void {
			if ( self::get_meta_key() !== $key ) {
				return;
			}
			$roles = array_diff( array_keys( is_array( $value ) ? $value : array() ), array( Role::PREFIX . DefaultRoles::READER ) );
			$kept  = get_transient( self::KEPT );
			// Readers come every minute and change nothing here.
			if ( array_filter( $roles, static fn( int|string $role ): bool => 'administrator' === $role || str_starts_with( (string) $role, Role::PREFIX ) ) || ( is_array( $kept ) && in_array( $user_id, $kept, true ) ) ) {
				$this->database->after_commit(
					static function (): void {
						delete_transient( self::KEPT );
					}
				);
			}
		};
		foreach ( array( 'added_user_meta', 'updated_user_meta', 'deleted_user_meta' ) as $hook ) {
			add_action( $hook, $forget, 10, 4 );
		}
	}

	/**
	 * Where WordPress keeps the roles for this site.
	 */
	private static function get_meta_key(): string {
		global $wpdb;
		return $wpdb->get_blog_prefix() . 'capabilities';
	}
}
