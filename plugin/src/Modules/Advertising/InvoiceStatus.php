<?php
/**
 * State of an invoice.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An invoice that was issued is never changed or deleted.
 */
enum InvoiceStatus: string {
	case Issued    = 'issued';
	case Paid      = 'paid';
	case Credited  = 'credited';
	case Cancelled = 'cancelled';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Issued    => __( 'Open', 'pressylo' ),
			self::Paid      => __( 'Paid', 'pressylo' ),
			self::Credited  => __( 'Credited', 'pressylo' ),
			self::Cancelled => __( 'Cancelled', 'pressylo' ),
		};
	}
}
