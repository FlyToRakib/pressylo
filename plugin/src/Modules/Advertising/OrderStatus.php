<?php
/**
 * State of an order.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A cancelled order ends its campaigns.
 */
enum OrderStatus: string {
	case Draft     = 'draft';
	case Confirmed = 'confirmed';
	case Cancelled = 'cancelled';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Draft     => __( 'Draft', 'pressylo' ),
			self::Confirmed => __( 'Confirmed', 'pressylo' ),
			self::Cancelled => __( 'Cancelled', 'pressylo' ),
		};
	}
}
