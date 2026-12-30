<?php
/**
 * How somebody paid.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Payments are written down by hand.
 */
enum PaymentMethod: string {
	case Bank   = 'bank';
	case Cash   = 'cash';
	case Mobile = 'mobile';
	case Card   = 'card';
	case Cheque = 'cheque';
	case Other  = 'other';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Bank   => __( 'Bank transfer', 'pressylo' ),
			self::Cash   => __( 'Cash', 'pressylo' ),
			self::Mobile => __( 'Mobile payment', 'pressylo' ),
			self::Card   => __( 'Card', 'pressylo' ),
			self::Cheque => __( 'Cheque', 'pressylo' ),
			self::Other  => __( 'Something else', 'pressylo' ),
		};
	}
}
