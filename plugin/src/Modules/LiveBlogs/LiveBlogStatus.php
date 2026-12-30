<?php
/**
 * Where a live blog stands.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It begins with the first entry and ends when an editor says so.
 */
enum LiveBlogStatus: string {
	case Upcoming = 'upcoming';
	case Live     = 'live';
	case Ended    = 'ended';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Upcoming => __( 'Starts soon', 'pressylo' ),
			self::Live     => __( 'Live', 'pressylo' ),
			self::Ended    => __( 'Live blog has ended', 'pressylo' ),
		};
	}
}
