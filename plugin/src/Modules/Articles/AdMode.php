<?php
/**
 * Which ads an article may show.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For stories about a tragedy, somebody switches them off.
 */
enum AdMode: string {
	case All     = 'all';
	case OwnOnly = 'own_only';
	case None    = 'none';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::All     => __( 'All ads', 'pressylo' ),
			self::OwnOnly => __( 'Only our own ads', 'pressylo' ),
			self::None    => __( 'No ads', 'pressylo' ),
		};
	}
}
