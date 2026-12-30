<?php
/**
 * Fills the front page.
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
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Theme\PublicPages;
use Pressylo\Theme\ThemeSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works out which article stands where. An article appears only once. The list
 * is prepared, so a reader never waits for it.
 */
final class FrontPage {

	/**
	 * How long the list is fresh when nothing happens.
	 */
	private const SECONDS = MINUTE_IN_SECONDS;

	/**
	 * How many of the newest articles are looked at for the top.
	 */
	private const CANDIDATES = 80;

	/**
	 * Formats with their own place, so they do not stand at the top.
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
	 * Zones whose heading leads to a list of our own.
	 */
	private const ZONE_PAGES = array(
		'latest'  => '',
		'video'   => 'video',
		'audio'   => 'audio',
		'gallery' => 'gallery',
	);

	/**
	 * Articles that already have a place.
	 *
	 * @var array<int, true>
	 */
	private array $used = array();

	/**
	 * What is needed.
	 *
	 * @param ReaderListRepository $lists    The queries.
	 * @param PublicArticles       $articles Checks and loads articles.
	 * @param ArticleRecords       $records  Rows of articles.
	 * @param PreparedLists        $prepared Keeps the finished list.
	 * @param PublicPages          $pages    Addresses.
	 */
	public function __construct(
		private readonly ReaderListRepository $lists,
		private readonly PublicArticles $articles,
		private readonly ArticleRecords $records,
		private readonly PreparedLists $prepared,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * The zones in their order.
	 *
	 * @return array{layout: string, zones: array<string, array{label: string, url: string, look: string, articles: list<int>}>}
	 */
	public function get(): array {
		$layouts = ThemeSupport::get_layouts();
		$chosen  = (string) get_theme_mod( 'front_page_layout', '' );
		$layout  = isset( $layouts[ $chosen ] ) ? $chosen : (string) array_key_first( $layouts );
		$zones   = array_filter( (array) ( $layouts[ $layout ]['zones'] ?? array() ), static fn( mixed $zone ): bool => is_array( $zone ) && isset( $zone['key'] ) );
		$found   = $this->prepared->get( "front_page:{$layout}:" . get_stylesheet(), self::SECONDS, fn(): array => $this->fill( array_values( $zones ) ) );
		// The list may be some minutes old. What was taken away since then disappears here.
		$ids    = array_values( array_unique( array_merge( array(), ...array_column( $found, 'articles' ) ) ) );
		$listed = array_flip( $this->articles->keep_listed( array_values( array_map( intval( ... ), $ids ) ) ) );
		$filled = array();
		foreach ( $zones as $zone ) {
			$key  = (string) $zone['key'];
			$part = $found[ $key ] ?? null;
			if ( ! $part ) {
				continue;
			}
			$articles = array_values( array_filter( $part['articles'], static fn( int $id ): bool => isset( $listed[ $id ] ) ) );
			if ( ! $articles && $part['articles'] ) {
				continue;
			}
			$section        = $part['section_id'] ? PublicArticles::describe_section( $part['section_id'] ) : null;
			$filled[ $key ] = array(
				'label'    => $section['name'] ?? (string) ( $zone['label'] ?? '' ),
				'url'      => $section['url'] ?? ( isset( self::ZONE_PAGES[ $key ] ) ? $this->pages->get_url( 'latest', self::ZONE_PAGES[ $key ] ) : '' ),
				'look'     => (string) ( $zone['look'] ?? ( (array) ( $zone['looks'] ?? array( '' ) ) )[0] ?? '' ),
				'articles' => $articles,
			);
		}
		return array(
			'layout' => $layout,
			'zones'  => $filled,
		);
	}

	/**
	 * Chooses the articles of all zones.
	 *
	 * @param list<array<string, mixed>> $zones What the theme declares.
	 * @return array<string, array{section_id: int, articles: list<int>}>
	 */
	private function fill( array $zones ): array {
		$this->used = array();
		$sections   = $this->find_largest_sections();
		$filled     = array();
		// Zones for one kind come first. Otherwise "Latest" takes the live blog away.
		$is_special = static fn( array $zone ): bool => 'in_depth' !== $zone['key'] && isset( self::ZONE_FORMATS[ $zone['key'] ] );
		usort( $zones, static fn( array $one, array $two ): int => $is_special( $two ) <=> $is_special( $one ) );
		foreach ( $zones as $zone ) {
			$key     = (string) $zone['key'];
			$count   = (int) ( $zone['count'] ?? $zone['max'] ?? 4 );
			$least   = (int) ( $zone['min'] ?? 0 );
			$section = 0;
			if ( str_starts_with( $key, 'section_row_' ) ) {
				// Sections with too few articles leave their place to the next one.
				do {
					$section = (int) array_shift( $sections );
					$ids     = $section ? $this->take( $this->lists->find_in_term( $section, $count * 6 ), $count, $least ) : array();
				} while ( $section && ! $ids );
			} else {
				$ids = match ( true ) {
					in_array( $key, array( 'lead_story', 'top_stories' ), true ) => $this->take( $this->find_top_articles( 'lead_story' === $key ), $count ),
					'latest' === $key => $this->take( $this->lists->find_newest( $count * 3 + 20 ), $count ),
					isset( self::ZONE_FORMATS[ $key ] ) => $this->take( $this->find_special( $key, $count ), $count ),
					default => array(),
				};
			}
			if ( $ids || ! isset( $zone['fill_modes'] ) || in_array( 'by_itself', (array) $zone['fill_modes'], true ) || 'most_read' === $key ) {
				$filled[ $key ] = array(
					'section_id' => $section,
					'articles'   => $ids,
				);
			}
		}
		return $filled;
	}

	/**
	 * Takes articles that have no place yet.
	 *
	 * @param list<int> $ids   Articles, the best first.
	 * @param int       $most  Most of them.
	 * @param int       $least Fewer than these are not enough for a zone.
	 * @return list<int>
	 */
	private function take( array $ids, int $most, int $least = 0 ): array {
		$free = array_values( array_filter( $ids, fn( int $id ): bool => ! isset( $this->used[ $id ] ) ) );
		$free = $this->articles->keep_listed( array_slice( $free, 0, $most * 2 ), $most );
		if ( count( $free ) < $least ) {
			return array();
		}
		$this->used += array_fill_keys( $free, true );
		return $free;
	}

	/**
	 * What belongs to the top of the page: articles that editors keep on top,
	 * then important ones, then the newest. No section has more than two.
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
		// A live blog without a new word since yesterday is over.
		return array_values( array_filter( $this->articles->keep_listed( $ids ), static fn( int $id ): bool => (int) get_post_modified_time( 'U', true, $id ) > time() - DAY_IN_SECONDS ) );
	}

	/**
	 * Sections at the top level, the one with the most articles first.
	 *
	 * @return list<int>
	 */
	private function find_largest_sections(): array {
		$ids = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'parent'     => 0,
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => 100,
			)
		);
		$ids = array_values( array_map( intval( ... ), is_array( $ids ) ? array_filter( $ids, is_numeric( ... ) ) : array() ) );
		return array_keys( $this->lists->count_in_terms( $ids ) );
	}
}
