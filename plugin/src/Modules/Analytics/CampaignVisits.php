<?php
/**
 * Visits that a message of ours has brought.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An address in a newsletter or push message says which one it was.
 */
final class CampaignVisits {

	/**
	 * Counts visits by message.
	 *
	 * @param array<array-key, array<string, mixed>> $visits Of the part that counts visits.
	 * @param string                                 $prefix Name before the number.
	 * @return array<int, int> Visits by number of the message.
	 */
	public static function count( array $visits, string $prefix ): array {
		$counts = array();
		foreach ( $visits as $visit ) {
			$view = $visit['payload']['view'] ?? array();
			if ( ( $view['first'] ?? false ) && 1 === preg_match( '/^' . preg_quote( $prefix, '/' ) . '([0-9]{1,18})$/D', (string) ( $view['campaign'] ?? '' ), $found ) ) {
				$counts[ (int) $found[1] ] = ( $counts[ (int) $found[1] ] ?? 0 ) + 1;
			}
		}
		// Always in the same order, so two processes never wait for each other.
		ksort( $counts );
		return $counts;
	}
}
