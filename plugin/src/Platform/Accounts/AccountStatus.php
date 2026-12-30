<?php
/**
 * Whether an account may be used.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Somebody who leaves is suspended, never deleted. Articles and bylines stay.
 */
enum AccountStatus: string {

	private const OPTION = 'pressylo_account_status';

	case Active    = 'active';
	case Suspended = 'suspended';

	/**
	 * State of an account on this website.
	 *
	 * @param int $user_id WordPress user.
	 */
	public static function get( int $user_id ): self {
		return self::tryFrom( (string) get_user_option( self::OPTION, $user_id ) ) ?? self::Active;
	}

	/**
	 * Saves the state.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function save( int $user_id ): void {
		if ( self::Active === $this ) {
			delete_user_option( $user_id, self::OPTION );
		} else {
			update_user_option( $user_id, self::OPTION, $this->value );
		}
	}

	/**
	 * Condition for a list of users.
	 *
	 * @param string $status "active" or "suspended".
	 * @return array<string, string>
	 */
	public static function get_condition( string $status ): array {
		global $wpdb;
		return array(
			'key'     => $wpdb->get_blog_prefix() . self::OPTION,
			'compare' => self::Suspended->value === $status ? 'EXISTS' : 'NOT EXISTS',
		);
	}
}
