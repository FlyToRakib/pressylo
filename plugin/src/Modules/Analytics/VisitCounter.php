<?php
/**
 * Adds up the pages that readers opened.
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
 * Gets the messages of about a minute. Articles that do not exist, and
 * browsers that open one page again and again, are not counted.
 */
final class VisitCounter {

	/**
	 * Views of one article by one browser within a minute.
	 */
	private const MOST_VIEWS = 3;
	private const STEP       = 5 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ArticleStatRepository  $articles  Readers of each day.
	 * @param ReferrerStatRepository $referrers Where they came from.
	 * @param RecentViewRepository   $recent    The last day.
	 * @param SearchTermRepository   $terms     What they looked for.
	 * @param Database               $database  Finds public articles.
	 * @param VisitCounting          $settings  Whether only a part is counted.
	 */
	public function __construct(
		private readonly ArticleStatRepository $articles,
		private readonly ReferrerStatRepository $referrers,
		private readonly RecentViewRepository $recent,
		private readonly SearchTermRepository $terms,
		private readonly Database $database,
		private readonly VisitCounting $settings,
	) {
	}

	/**
	 * Adds the messages of some pages.
	 *
	 * @param list<array<string, mixed>> $visits Of VisitProcessor.
	 */
	public function count( array $visits ): void {
		$visits = array_values( array_filter( $visits, static fn( array $visit ): bool => isset( $visit['payload']['view'] ) ) );
		if ( ! $visits ) {
			return;
		}
		$times  = $this->settings->get_step();
		$public = $this->find_public( array_values( array_unique( array_filter( array_map( static fn( array $visit ): int => $visit['payload']['view']['article'], $visits ) ) ) ) );
		$days   = array();
		$recent = array();
		$from   = array();
		$terms  = array();
		$seen   = array();
		foreach ( $visits as $visit ) {
			$view = $visit['payload']['view'];
			$id   = isset( $public[ $view['article'] ] ) ? $view['article'] : 0;
			$mark = "{$visit['visitor_day_hash']}:{$id}";
			if ( $view['first'] ) {
				$seen[ $mark ] = ( $seen[ $mark ] ?? 0 ) + 1;
			}
			if ( ( $seen[ $mark ] ?? 0 ) > self::MOST_VIEWS ) {
				continue;
			}
			$day    = get_date_from_gmt( $visit['received_at'], 'Y-m-d' );
			$count  = $view['first'] ? $times : 0;
			$source = $view['first'] && ! $view['is_inside'] ? VisitSource::find( $view['host'], $view['medium'] )->value : '';

			$days[ "{$day}:{$id}" ] ??= array(
				'stat_on'      => $day,
				'article_id'   => $id,
				'view_count'   => 0,
				'visit_count'  => 0,
				'read_seconds' => 0,
				'scroll_sum'   => 0,
				'phone_count'  => 0,
			);
			$row                      = &$days[ "{$day}:{$id}" ];
			$row['view_count']       += $count;
			$row['visit_count']      += '' === $source ? 0 : $times;
			$row['read_seconds']     += $view['seconds'] * $times;
			$row['scroll_sum']       += $view['depth'] * $times;
			$row['phone_count']      += 'phone' === $view['device'] ? $count : 0;
			unset( $row );
			if ( $count ) {
				$step                                     = gmdate( 'Y-m-d H:i:s', intdiv( (int) strtotime( "{$visit['received_at']} UTC" ), self::STEP ) * self::STEP );
				$recent[ "{$step}:{$id}" ]              ??= array(
					'viewed_at'  => $step,
					'article_id' => $id,
					'view_count' => 0,
				);
				$recent[ "{$step}:{$id}" ]['view_count'] += $count;
			}
			if ( '' !== $source ) {
				$from[ "{$day}:{$id}:{$source}" ]              ??= array(
					'stat_on'    => $day,
					'article_id' => $id,
					'source'     => $source,
					'view_count' => 0,
				);
				$from[ "{$day}:{$id}:{$source}" ]['view_count'] += $times;
			}
			if ( '' !== $view['term'] && $view['first'] ) {
				$terms[ "{$day}:{$view['term']}" ]                ??= array(
					'stat_on'      => $day,
					'term'         => $view['term'],
					'search_count' => 0,
				);
				$terms[ "{$day}:{$view['term']}" ]['search_count'] += $times;
			}
		}
		// Always in the same order, so two processes never wait for each other.
		foreach ( array( &$days, &$recent, &$from, &$terms ) as &$rows ) {
			ksort( $rows );
		}
		unset( $rows );
		$this->articles->add( array_values( $days ) );
		$this->recent->add( array_values( $recent ) );
		$this->referrers->add( array_values( $from ) );
		$this->terms->add( array_values( $terms ) );
	}

	/**
	 * Which of these articles are public.
	 *
	 * @param list<int> $ids What browsers have sent.
	 * @return array<int, true>
	 */
	private function find_public( array $ids ): array {
		if ( ! $ids ) {
			return array();
		}
		$rows = $this->database->select_rows( 'SELECT id FROM %i WHERE id IN ( ' . Database::list_placeholders( count( $ids ) ) . " ) AND post_status = 'publish'", array( $this->database->get_table( 'article_details' ), ...$ids ) );
		return array_fill_keys( array_map( intval( ... ), array_column( $rows, 'id' ) ), true );
	}
}
