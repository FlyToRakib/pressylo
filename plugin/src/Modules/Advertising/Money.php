<?php
/**
 * Amounts of money.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whole numbers of hundredths, so nothing is lost by rounding.
 */
final class Money {

	/**
	 * A share, rounded as on every bill.
	 *
	 * @param int $amount In hundredths.
	 * @param int $rate   In hundredths of a percent, e.g. 1500 for 15 percent.
	 */
	public static function take_rate( int $amount, int $rate ): int {
		return (int) round( $amount * $rate / 10000 );
	}

	/**
	 * As people read it.
	 *
	 * @param int    $amount   In hundredths.
	 * @param string $currency E.g. "BDT".
	 */
	public static function write( int $amount, string $currency ): string {
		return number_format_i18n( $amount / 100, 2 ) . ' ' . $currency;
	}
}
