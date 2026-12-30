<?php
/**
 * Adds up what was counted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs every minute. Each part of Pressylo takes from a message what it needs.
 */
final class VisitProcessor {

	private const AT_ONCE = 1000;
	private const SECONDS = 20;

	/**
	 * What is needed.
	 *
	 * @param MetricEventRepository $events   The messages.
	 * @param Database              $database Transactions.
	 */
	public function __construct( private readonly MetricEventRepository $events, private readonly Database $database ) {
	}

	/**
	 * Works until nothing is left or the time is over.
	 */
	public function run(): void {
		$end = time() + self::SECONDS;
		do {
			$count = $this->database->run_transaction( $this->process( ... ) );
		} while ( self::AT_ONCE === $count && time() < $end );
	}

	/**
	 * One part of them. Numbers and messages change together, so nothing is
	 * counted twice.
	 */
	private function process(): int {
		$rows = $this->events->take( self::AT_ONCE );
		if ( $rows ) {
			/**
			 * Messages of visits, to add up.
			 *
			 * @since 0.1.0
			 *
			 * @param list<array<string, mixed>> $visits Each with "received_at", "visitor_day_hash" and "payload".
			 */
			do_action( 'pressylo_visits_counted', $rows );
			$this->events->forget_until( $rows[ count( $rows ) - 1 ]['id'] );
		}
		return count( $rows );
	}
}
