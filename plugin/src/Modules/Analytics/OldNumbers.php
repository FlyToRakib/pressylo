<?php
/**
 * Makes months of old days.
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
 * After thirteen months nobody asks for single days any more, and the tables
 * stay small.
 */
final class OldNumbers {

	private const PLACE    = 'pressylo_numbers_joined_until';
	private const MONTHS   = 13;
	private const AT_ONCE  = 3;
	private const VIEW_AGE = 25 * HOUR_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ArticleStatRepository  $articles  Readers of each day.
	 * @param ReferrerStatRepository $referrers Where they came from.
	 * @param RecentViewRepository   $recent    The last day.
	 * @param Database               $database  Transactions.
	 */
	public function __construct(
		private readonly ArticleStatRepository $articles,
		private readonly ReferrerStatRepository $referrers,
		private readonly RecentViewRepository $recent,
		private readonly Database $database,
	) {
	}

	/**
	 * Runs every day.
	 */
	public function run(): void {
		$this->recent->forget_before( gmdate( 'Y-m-d H:i:s', time() - self::VIEW_AGE ) );
		$end = gmdate( 'Y-m-01', (int) strtotime( gmdate( 'Y-m-01' ) . ' -' . self::MONTHS . ' months UTC' ) );
		for ( $turn = 0; $turn < self::AT_ONCE; $turn++ ) {
			$place  = (string) get_option( self::PLACE, '1970-01-01' );
			$oldest = $this->articles->find_oldest( $place );
			if ( null === $oldest || $oldest >= $end ) {
				return;
			}
			$first = substr( $oldest, 0, 8 ) . '01';
			$last  = gmdate( 'Y-m-t', (int) strtotime( "{$first} UTC" ) );
			$this->database->run_transaction(
				function () use ( $first, $last ): void {
					$this->articles->join_month( $first, $last );
					$this->referrers->join_month( $first, $last );
				}
			);
			update_option( self::PLACE, gmdate( 'Y-m-d', (int) strtotime( "{$last} +1 day UTC" ) ), false );
		}
	}
}
