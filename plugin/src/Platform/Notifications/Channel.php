<?php
/**
 * Ways to a person besides the bell.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The bell in the Newsroom is always on, so it is no choice.
 */
enum Channel: string {
	case Push  = 'push';
	case Email = 'email';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Push  => __( 'Push', 'pressylo' ),
			self::Email => __( 'Email', 'pressylo' ),
		};
	}
}
