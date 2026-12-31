<?php
/**
 * Chooses the articles of a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderListRepository;
use Pressylo\Modules\Articles\ReaderLists;
use Pressylo\Modules\Taxonomy\Terms;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What editors have put somewhere comes first. The rest is chosen by rules, so
 * a zone that nobody fills is never empty.
 */
final class PageFiller {

	/**
	 * How many of the newest articles are looked at for the top.
	 */
	private const CANDIDATES = 80;

	/**
	 * Formats with their own place, so they do not stand at the top by themselves.
	 */
	private const SPECIAL_FORMATS = array( 'live_blog', 'video', 'audio', 'gallery', 'opinion', 'editorial', 'press_release', 'sponsored' );

	/**
	 * Zones that show one kind of article.
	 */
	private const ZONE_FORMATS = array(
		'live_now' => array( 'live_blog' ),
		'video'    => array( 'video' ),
		'audio'    => array( 'audio' ),
		'gallery'  => array( 'gallery' ),
		'opinion'  => ReaderLists::OPINION,
		'in_depth' => array( 'analysis', 'explainer', 'interview' ),
	);

	/**
	 * Articles that already have a place.
	 *
	 * @var array<int, true>
	 */
	private array $used = array();

	/**
	 * Sections that still have no place, the largest first.
	 *
	 * @var list<int>
	 */
	private array $free_sections = array();

	/**
	 * What is needed.
	 *
	 * @param ReaderListRepository $lists    The queries.
	 * @param PublicArticles       $articles Checks and loads articles.
	 * @param ArticleRecords       $records  Rows of articles.
	 */
	public function __construct(
		private readonly ReaderListRepository $lists,
		private readonly PublicArticles $articles,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Chooses the articles of all zones.
	 *
	 * @param PlannedPage $page The page.
	 * @param PagePlan    $plan What the editors want.
	 * @return array<string, array{section_id: int, coverage_id: int, articles: list<int>, headlines: array<int, string>}> By zone.
	 */
	public function fill( PlannedPage $page, PagePlan $plan ): array {
		$this->used = array();
		$shown      = array_filter( $plan->zones, static fn( ZonePlan $zone ): bool => ! $zone->is_hidden );
		$placed     = array();
		// All chosen articles first, so nothing above takes them away.
		foreach ( $shown as $key => $zone ) {
			$placed[ $key ] = $this->find_placed( $zone, $plan->placements[ $key ] ?? array() );
		}
		$chosen              = array_filter( array_column( $shown, 'section_id' ) );
		$this->free_sections = $page->is_front() ? array_values( array_diff( $this->find_largest_sections(), $chosen ) ) : array();
		$filled              = array();
		// Zones for one kind come first. Otherwise "Latest" takes the live blog away.
		$special = array_diff_key( array_intersect_key( $shown, self::ZONE_FORMATS ), array( 'in_depth' => true ) );
		foreach ( $special + $shown as $key => $zone ) {
			$ids  = array_keys( $placed[ $key ] );
			$free = $zone->count - count( $ids );
			if ( ZonePlan::MANUAL === $zone->fill_mode && $ids ) {
				$free = 0;
			}
			list( $section, $added ) = $free > 0 ? $this->find_automatic( $page, $zone, $free ) : array( $zone->section_id, array() );
			$ids                     = array( ...$ids, ...$added );
			if ( ! $ids && ! in_array( $zone->fill_mode, array( ZonePlan::BY_ITSELF, ZonePlan::MOST_READ, ZonePlan::COVERAGE ), true ) ) {
				continue;
			}
			$filled[ $key ] = array(
				'section_id'  => $section,
				'coverage_id' => $zone->coverage_id,
				'articles'    => $ids,
				'headlines'   => array_filter( $placed[ $key ] ),
			);
		}
		$ordered = array();
		foreach ( array_keys( $shown ) as $key ) {
			if ( isset( $filled[ $key ] ) ) {
				$ordered[ $key ] = $filled[ $key ];
			}
		}
		return $ordered;
	}

	/**
	 * Articles that editors have put into a zone, as far as readers may see them.
	 *
	 * @param ZonePlan                                                                  $zone     The zone.
	 * @param list<array{article_id: int, headline: string, pinned_until: string|null}> $articles In their order.
	 * @return array<int, string> Own headline by article.
	 */
	private function find_placed( ZonePlan $zone, array $articles ): array {
		if ( ! in_array( $zone->fill_mode, array( ZonePlan::MANUAL, ZonePlan::MIXED ), true ) ) {
			return array();
		}
		$now       = gmdate( 'Y-m-d H:i:s' );
		$articles  = array_filter( $articles, static fn( array $article ): bool => null === $article['pinned_until'] || $article['pinned_until'] > $now );
		$headlines = array_column( $articles, 'headline', 'article_id' );
		$ids       = $this->take( array_keys( $headlines ), $zone->count, 0, $zone->allows_repeats );
		$placed    = array();
		foreach ( $ids as $id ) {
			$placed[ $id ] = $headlines[ $id ];
		}
		return $placed;
	}

	/**
	 * Articles by the rules of a zone.
	 *
	 * @param PlannedPage $page  The page.
	 * @param ZonePlan    $zone  The zone.
	 * @param int         $count How many are missing.
	 * @return array{0: int, 1: list<int>} The section, and the articles.
	 */
	private function find_automatic( PlannedPage $page, ZonePlan $zone, int $count ): array {
		$key     = $zone->key;
		$repeats = $zone->allows_repeats;
		$least   = max( 0, $zone->min - ( $zone->count - $count ) );
		if ( ! $page->is_front() ) {
			$is_kind = isset( self::ZONE_FORMATS[ $key ] );
			if ( ! $is_kind && ! in_array( $key, array( 'lead_story', 'top_stories', 'latest' ), true ) ) {
				return array( 0, array() );
			}
			$ids = $this->lists->find_in_term( $page->section_id, $is_kind ? self::CANDIDATES : $count * 3 + 20 );
			$ids = $is_kind ? array_values( array_filter( $ids, fn( int $id ): bool => in_array( $this->get_format( $id ), self::ZONE_FORMATS[ $key ], true ) ) ) : $ids;
			return array( 0, $this->take( $ids, $count, 0, $repeats ) );
		}
		if ( $zone->takes_section() ) {
			if ( $zone->section_id ) {
				return array( $zone->section_id, $this->take( $this->lists->find_in_term( $zone->section_id, $count * 6 ), $count, 0, $repeats ) );
			}
			// Sections with too few articles leave their place to the next one.
			do {
				$section = (int) array_shift( $this->free_sections );
				$ids     = $section ? $this->take( $this->lists->find_in_term( $section, $count * 6 ), $count, $least, $repeats ) : array();
			} while ( $section && ! $ids );
			return array( $section, $ids );
		}
		$ids = match ( true ) {
			in_array( $key, array( 'lead_story', 'top_stories' ), true ) => $this->find_top_articles( 'lead_story' === $key ),
			'latest' === $key => $this->lists->find_newest( $count * 3 + 20 ),
			isset( self::ZONE_FORMATS[ $key ] ) => $this->find_special( $key, $count ),
			default => array(),
		};
		return array( 0, $this->take( $ids, $count, 0, $repeats ) );
	}

	/**
	 * Takes articles that have no place yet.
	 *
	 * @param list<int> $ids     Articles, the best first.
	 * @param int       $most    Most of them.
	 * @param int       $least   Fewer than these are not enough for a zone.
	 * @param bool      $repeats Whether they may stand somewhere else too.
	 * @return list<int>
	 */
	private function take( array $ids, int $most, int $least, bool $repeats ): array {
		$free = $repeats ? $ids : array_values( array_filter( $ids, fn( int $id ): bool => ! isset( $this->used[ $id ] ) ) );
		$free = $this->articles->keep_listed( array_slice( $free, 0, $most * 2 + 5 ), $most );
		if ( count( $free ) < $least ) {
			return array();
		}
		$this->used += array_fill_keys( $free, true );
		return $free;
	}

	/**
	 * What belongs to the top of the page: articles that editors keep on top,
	 * then important ones, then the newest. No section has more than three.
	 *
	 * @param bool $needs_picture For the largest story.
	 * @return list<int>
	 */
	private function find_top_articles( bool $needs_picture ): array {
		$kept = array_values( array_map( intval( ... ), (array) get_option( 'sticky_posts', array() ) ) );
		$ids  = array_values( array_unique( array( ...$kept, ...$this->lists->find_newest( self::CANDIDATES ) ) ) );
		$ids  = $this->articles->keep_listed( $ids );
		$rows = array();
		foreach ( $ids as $place => $id ) {
			$post = get_post( $id );
			$row  = $post ? $this->records->get( $post ) : array();
			if ( ! $row || in_array( $row['story_format'], self::SPECIAL_FORMATS, true ) ) {
				continue;
			}
			// After a day and a half an important article is as old as all others.
			$is_new = $row['published_at'] > gmdate( 'Y-m-d H:i:s', time() - 36 * HOUR_IN_SECONDS );
			$rows[] = array(
				'id'      => $id,
				'section' => $row['main_section_id'],
				'order'   => array( in_array( $id, $kept, true ) ? 0 : 1, $needs_picture && ! has_post_thumbnail( $id ) ? 1 : 0, $is_new ? -$row['priority'] : 0, $place ),
			);
		}
		usort( $rows, static fn( array $one, array $two ): int => $one['order'] <=> $two['order'] );
		$counts = array();
		$first  = array();
		$rest   = array();
		foreach ( $rows as $row ) {
			$counts[ $row['section'] ] = ( $counts[ $row['section'] ] ?? 0 ) + 1;
			if ( $counts[ $row['section'] ] <= 3 ) {
				$first[] = $row['id'];
			} else {
				$rest[] = $row['id'];
			}
		}
		return array( ...$first, ...$rest );
	}

	/**
	 * Articles of a zone with one kind.
	 *
	 * @param string $key   The zone.
	 * @param int    $count How many it shows.
	 * @return list<int>
	 */
	private function find_special( string $key, int $count ): array {
		$ids = $this->lists->find_by_format( self::ZONE_FORMATS[ $key ], $count * 3 + 5 );
		if ( 'live_now' !== $key ) {
			return $ids;
		}
		/**
		 * Live blogs that readers can follow now.
		 *
		 * @since 0.1.0
		 *
		 * @param list<int> $ids The newest live blogs.
		 */
		$ids = apply_filters( 'pressylo_running_live_blogs', $ids );
		return is_array( $ids ) ? array_values( array_map( intval( ... ), $ids ) ) : array();
	}

	/**
	 * Format of an article.
	 *
	 * @param int $id The article.
	 */
	private function get_format( int $id ): string {
		$post = get_post( $id );
		return $post ? (string) $this->records->get( $post )['story_format'] : '';
	}

	/**
	 * Sections at the top level, the one with the most articles first.
	 *
	 * @return list<int>
	 */
	private function find_largest_sections(): array {
		$sections = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'hide_empty' => false,
				'orderby'    => 'term_id',
			)
		);
		$parents  = array();
		$numbers  = array();
		foreach ( is_array( $sections ) ? $sections : array() as $section ) {
			if ( $section instanceof WP_Term ) {
				$parents[ $section->term_id ] = $section->parent;
				$numbers[ $section->term_id ] = $section->count;
			}
		}
		// WordPress keeps these numbers. Counting a million articles would take two seconds.
		$totals = array();
		foreach ( $numbers as $id => $number ) {
			for ( $top = $id, $level = 0; $level < 10 && isset( $parents[ $parents[ $top ] ] ); $level++ ) {
				$top = $parents[ $top ];
			}
			$totals[ $top ] = ( $totals[ $top ] ?? 0 ) + $number;
		}
		$totals = array_filter( $totals );
		arsort( $totals );
		return array_keys( $totals );
	}
}
