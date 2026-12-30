<?php
/**
 * How an ad is paid.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Views and clicks need counting.
 */
enum PriceModel: string {
	case Fixed = 'fixed';
	case Cpm   = 'cpm';
	case Cpc   = 'cpc';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Fixed => __( 'Fixed price', 'pressylo' ),
			self::Cpm   => __( 'Per 1,000 views', 'pressylo' ),
			self::Cpc   => __( 'Per click', 'pressylo' ),
		};
	}
}
