<?php
/**
 * A moment in the database, for others.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The database keeps world time without saying so. Outside it has to be said.
 */
final class Moment {

	/**
	 * E.g. "2026-05-01T08:30:00+00:00". WordPress's mysql2date() would take the
	 * value for the time of the website.
	 *
	 * @param string|null $utc As in the database.
	 * @return string Empty when there is none.
	 */
	public static function format( ?string $utc ): string {
		$time = null === $utc || '' === $utc || str_starts_with( $utc, '0000' ) ? false : strtotime( "{$utc} UTC" );
		return false === $time ? '' : gmdate( DATE_ATOM, $time );
	}
}
