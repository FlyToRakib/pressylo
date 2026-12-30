<?php
/**
 * Articles that most people read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prepared every five minutes, so the website never adds up anything.
 */
final class MostRead {

	public const PERIODS = array( 'hour', 'day', 'week' );

	/**
	 * Sponsored articles are advertising and never in this list.
	 */
	public const PUBLIC_ONLY = "s.article_id > 0 AND d.post_status = 'publish' AND d.is_sponsored = 0 AND d.retracted_at IS NULL";

	private const SECONDS = 5 * MINUTE_IN_SECONDS;
	private const MOST    = 60;

	/**
	 * What is needed.
	 *
	 * @param PreparedLists         $lists    Keeps them.
	 * @param RecentViewRepository  $recent   The last day.
	 * @param ArticleStatRepository $articles The last week.
	 * @param VisitCounting         $settings Whether visits are counted.
	 */
	public function __construct(
		private readonly PreparedLists $lists,
		private readonly RecentViewRepository $recent,
		private readonly ArticleStatRepository $articles,
		private readonly VisitCounting $settings,
	) {
	}

	/**
	 * The list.
	 *
	 * @param string $period     One of PERIODS.
	 * @param int    $section_id Only there and below. 0 is everywhere.
	 * @return array<int, int> Views by article, the most read first. Empty as long as nobody counts.
	 */
	public function find( string $period, int $section_id = 0 ): array {
		if ( ! $this->settings->is_on() ) {
			return array();
		}
		return $this->lists->get(
			"most_read:{$period}:{$section_id}",
			self::SECONDS,
			function () use ( $period, $section_id ): array {
				$sections = array();
				if ( $section_id ) {
					$below    = get_term_children( $section_id, Terms::SECTION );
					$sections = array( $section_id, ...( is_array( $below ) ? array_map( intval( ... ), array_values( $below ) ) : array() ) );
				}
				return match ( $period ) {
					'hour'  => $this->recent->find_most_read( gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ), $sections, self::MOST ),
					'day'   => $this->recent->find_most_read( gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ), $sections, self::MOST ),
					default => $this->articles->find_most_read( (string) wp_date( 'Y-m-d', time() - 6 * DAY_IN_SECONDS ), $sections, self::MOST ),
				};
			}
		);
	}

	/**
	 * Answers the theme. The day comes first. On a quiet day the week fills up.
	 *
	 * @param list<int>            $ids  Answer so far.
	 * @param array<string, mixed> $args "period", "section_id" and "limit".
	 * @return list<int>
	 */
	public function add_to_theme( array $ids, array $args ): array {
		$section_id = (int) ( $args['section_id'] ?? 0 );
		$period     = in_array( $args['period'] ?? '', self::PERIODS, true ) ? $args['period'] : 'day';
		$found      = $this->find( $period, $section_id );
		if ( count( $found ) < (int) ( $args['limit'] ?? 5 ) && 'week' !== $period ) {
			$found += $this->find( 'week', $section_id );
		}
		return $found ? array_keys( $found ) : $ids;
	}

	/**
	 * Condition for sections.
	 *
	 * @param list<int> $section_ids Their ids.
	 */
	public static function limit_sections( array $section_ids ): string {
		return $section_ids ? ' AND d.main_section_id IN ( ' . Database::list_placeholders( count( $section_ids ) ) . ' )' : '';
	}

	/**
	 * Rows as a list.
	 *
	 * @param list<array<string, string|null>> $rows With "article_id" and "views".
	 * @return array<int, int>
	 */
	public static function to_counts( array $rows ): array {
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ (int) $row['article_id'] ] = (int) $row['views'];
		}
		return $counts;
	}
}
