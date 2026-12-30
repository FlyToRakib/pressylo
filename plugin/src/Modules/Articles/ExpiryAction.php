<?php
/**
 * What happens when an article is out of date.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example an announcement of an event.
 */
enum ExpiryAction: string {
	case Unlist    = 'unlist';
	case Unpublish = 'unpublish';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Unlist    => __( 'Remove it from all lists', 'pressylo' ),
			self::Unpublish => __( 'Unpublish it', 'pressylo' ),
		};
	}
}
