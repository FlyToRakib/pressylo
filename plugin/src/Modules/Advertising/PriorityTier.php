<?php
/**
 * Which campaigns come first.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A lower tier is shown only when nothing of a higher one fits.
 */
enum PriorityTier: string {
	case Sponsorship = 'sponsorship';
	case Standard    = 'standard';
	case Network     = 'network';
	case House       = 'house';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Sponsorship => __( 'Sponsorship', 'pressylo' ),
			self::Standard    => __( 'Sold', 'pressylo' ),
			self::Network     => __( 'Ad network', 'pressylo' ),
			self::House       => __( 'Our own ad', 'pressylo' ),
		};
	}

	/**
	 * Its place. The first one wins.
	 */
	public function get_rank(): int {
		return (int) array_search( $this, self::cases(), true );
	}
}
