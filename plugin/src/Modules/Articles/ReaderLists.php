<?php
/**
 * Lists of articles for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use DateTimeImmutable;
use Pressylo\Core\Container;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Brand\DateLine;
use Pressylo\Platform\Cache\ObjectCache;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;
use WP_Block_Type_Registry;
use WP_Post;
use WP_Query;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers the questions of themes, and the archives and search of WordPress.
 * WordPress's own queries would need seconds with a million articles.
 */
final class ReaderLists {

	/**
	 * How long numbers of articles and results of a search are remembered.
	 */
	private const SECONDS = 5 * MINUTE_IN_SECONDS;

	/**
	 * Formats of opinion pages.
	 */
	public const OPINION = array( 'opinion', 'editorial' );

	/**
	 * How far back a search can be limited, in days.
	 */
	public const PERIODS = array(
		'day'   => 1,
		'week'  => 7,
		'month' => 31,
		'year'  => 366,
	);

	/**
	 * Parameter of the search with one of the periods.
	 */
	public const PERIOD_PARAMETER = 'within';

	/**
	 * Names of the first and last day of a search in the address, as "2026-12-31".
	 */
	public const FROM_PARAMETER  = 'from_day';
	public const UNTIL_PARAMETER = 'until_day';

	/**
	 * When an older month got its first article or lost one, in seconds.
	 */
	private const MONTHS_CHANGED_AT = 'pressylo_months_changed_at';

	/**
	 * The author whose page is shown.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $author = null;

	/**
	 * What is needed.
	 *
	 * @param ReaderListRepository $lists    The queries.
	 * @param PublicArticles       $articles Checks and loads articles.
	 * @param PublicAuthors        $authors  Profiles.
	 * @param PreparedLists        $prepared Lists that are made before somebody asks.
	 * @param ObjectCache          $cache    Numbers of articles.
	 * @param Database             $database Tells when a change is complete.
	 */
	public function __construct(
		private readonly ReaderListRepository $lists,
		private readonly PublicArticles $articles,
		private readonly PublicAuthors $authors,
		private readonly PreparedLists $prepared,
		private readonly ObjectCache $cache,
		private readonly Database $database,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'query_vars', static fn( array $names ): array => array( ...$names, self::PERIOD_PARAMETER, self::FROM_PARAMETER, self::UNTIL_PARAMETER ) );
		add_filter( 'posts_pre_query', static fn( mixed $posts, WP_Query $query ): mixed => null === $posts && self::is_reader_list( $query ) ? $container->get( self::class )->answer( $query ) : $posts, 10, 2 );
		add_filter(
			'the_posts',
			static function ( mixed $posts, WP_Query $query ) use ( $container ): mixed {
				if ( is_array( $posts ) && $query->is_main_query() && ! is_admin() ) {
					$container->get( PublicArticles::class )->prime( array_values( array_map( intval( ... ), array_column( array_filter( $posts, static fn( mixed $post ): bool => $post instanceof WP_Post && 'post' === $post->post_type ), 'ID' ) ) ) );
				}
				return $posts;
			},
			10,
			2
		);
		add_filter(
			'pre_get_lastpostmodified',
			static function ( mixed $moment, string $timezone, string $type ) use ( $container ): mixed {
				$last = false === $moment && in_array( $type, array( 'any', 'post' ), true ) ? $container->get( ArticleDetailsRepository::class )->find_last_change() : '';
				if ( '' === $last ) {
					return $moment;
				}
				return 'blog' === strtolower( $timezone ) ? get_date_from_gmt( $last ) : $last;
			},
			10,
			3
		);
		add_filter( 'pre_render_block', static fn( mixed $html, array $block ): mixed => null === $html && 'core/archives' === ( $block['blockName'] ?? '' ) ? $container->get( self::class )->remember_months( $block ) : $html, 10, 2 );
		add_action( 'wp_after_insert_post', static fn( int $id, WP_Post $post, bool $is_old, ?WP_Post $before ) => $container->get( self::class )->note_months( $before, $post ), 10, 4 );
		add_action( 'deleted_post', static fn( int $id, WP_Post $post ) => $container->get( self::class )->note_months( $post, null ), 10, 2 );
		add_filter( 'get_archives_link', static fn( string $link ): string => self::write_archive_digits( $link ) );
		add_filter( 'pre_handle_404', static fn( mixed $is_handled ): bool => true === $is_handled || ( is_author() && null !== $container->get( self::class )->get_author() ) );
		add_filter( 'wp_get_attachment_image_attributes', static fn( array $attributes, WP_Post $picture ): array => $container->get( PublicArticles::class )->add_focal_point( $attributes, $picture ), 10, 2 );
		add_filter( 'author_link', static fn( string $url, mixed $user_id ): string => $container->get( PublicAuthors::class )->replace_url( $url, (int) $user_id ), 10, 2 );
		add_filter(
			'document_title_parts',
			static function ( array $parts ) use ( $container ): array {
				$author = is_author() ? $container->get( self::class )->get_author() : null;
				return $author ? array( 'title' => $author['name'] ) + $parts : $parts;
			}
		);
	}

	/**
	 * The block "Archives" lists all months. WordPress reads every article for
	 * it, on each page that has it. The list only changes when an article of a
	 * new month comes, or when all of a month are gone: see note_months().
	 *
	 * @param array<string, mixed> $block The block.
	 * @return string|null Null when WordPress shall make it.
	 */
	private function remember_months( array $block ): ?string {
		static $is_making = false;
		if ( $is_making ) {
			return null;
		}
		$last  = $this->lists->find_last_day();
		$month = '' === $last ? '' : substr( get_date_from_gmt( $last ), 0, 7 );
		$key   = 'pressylo_months_' . md5( (string) wp_json_encode( array( $block['attrs'] ?? array(), determine_locale(), $month, get_option( self::MONTHS_CHANGED_AT, '' ) ) ) );
		$saved = get_transient( $key );
		if ( is_string( $saved ) ) {
			// WordPress loads the styles of a block only when it makes the block itself.
			foreach ( WP_Block_Type_Registry::get_instance()->get_registered( 'core/archives' )->style_handles ?? array() as $style ) {
				wp_enqueue_style( $style );
			}
			return $saved;
		}
		$is_making = true;
		$html      = render_block( $block );
		$is_making = false;
		set_transient( $key, $html, DAY_IN_SECONDS );
		return $html;
	}

	/**
	 * Lets the list of months be made again when an article comes to an older
	 * month or leaves it. The newest month is part of the key of the list, so
	 * the news of today costs nothing.
	 *
	 * @param WP_Post|null $before The article before the change.
	 * @param WP_Post|null $after  The article now.
	 */
	private function note_months( ?WP_Post $before, ?WP_Post $after ): void {
		$read   = static fn( ?WP_Post $post ): string => $post && 'post' === $post->post_type && 'publish' === $post->post_status ? substr( $post->post_date, 0, 7 ) : '';
		$months = array( $read( $before ), $read( $after ) );
		if ( $months[0] !== $months[1] && array_diff( $months, array( '', wp_date( 'Y-m' ) ) ) ) {
			$this->database->after_commit(
				static function (): void {
					update_option( self::MONTHS_CHANGED_AT, (string) microtime( true ), true );
				}
			);
		}
	}

	/**
	 * Digits of the archive list as the language of the site writes them.
	 * Addresses and signs such as "&#8217;" stay as they are.
	 *
	 * @param string $link One link of the list, or one choice.
	 */
	private static function write_archive_digits( string $link ): string {
		return (string) preg_replace_callback( '/<[^>]*>|&#?\w+;|[^<&]+/', static fn( array $part ): string => in_array( $part[0][0], array( '<', '&' ), true ) ? $part[0] : DateLine::write_digits( $part[0] ), $link );
	}

	/**
	 * Newest articles, from a prepared list.
	 *
	 * @param int    $limit  Most articles.
	 * @param string $format "video", "audio", "gallery", "opinion" and so on. Empty for all.
	 * @return list<int>
	 */
	public function get_latest( int $limit, string $format = '' ): array {
		$limit = min( 50, max( 1, $limit ) );
		$ids   = $this->prepared->get(
			"latest:{$format}",
			MINUTE_IN_SECONDS,
			// Some more, because one may be taken away before the list is made again.
			fn(): array => '' === $format ? $this->lists->find_newest( 60 ) : $this->lists->find_by_format( self::get_formats( $format ), 60 )
		);
		return $this->articles->keep_listed( array_values( array_map( intval( ... ), array_slice( $ids, 0, $limit + 10 ) ) ), $limit );
	}

	/**
	 * One page of the newest articles.
	 *
	 * @param string $format Format, or empty for all.
	 * @param int    $size   Articles on a page.
	 * @param int    $page   Number of the page.
	 * @return array{ids: list<int>, count: int}
	 */
	public function get_latest_page( string $format, int $size, int $page ): array {
		$offset = ( $page - 1 ) * $size;
		return '' === $format ? array(
			'ids'   => $this->lists->find_newest( $size, $offset ),
			'count' => $this->count( 'all', fn(): int => $this->lists->count_all() ),
		) : array(
			'ids'   => $this->lists->find_by_format( self::get_formats( $format ), $size, $offset ),
			'count' => $this->count( "format:{$format}", fn(): int => $this->lists->count_by_format( self::get_formats( $format ) ) ),
		);
	}

	/**
	 * One page of the newest articles of a section, a topic or an author.
	 *
	 * @param string $kind "term" or "author".
	 * @param int    $id   Section, topic or profile.
	 * @param int    $size Articles on a page.
	 * @param int    $page Number of the page.
	 * @return array{ids: list<int>, count: int}
	 */
	public function get_page_of( string $kind, int $id, int $size, int $page ): array {
		$offset = ( $page - 1 ) * $size;
		return 'author' === $kind ? array(
			'ids'   => $this->articles->keep_listed( $this->lists->find_by_author( $id, $size, $offset ) ),
			'count' => $this->count( "author:{$id}", fn(): int => $this->lists->count_by_author( $id ) ),
		) : array(
			'ids'   => $this->articles->keep_listed( $this->lists->find_in_term( $id, $size, $offset ) ),
			'count' => $this->count( "term:{$id}", fn(): int => $this->lists->count_in_term( $id ) ),
		);
	}

	/**
	 * Newest articles of a section or topic.
	 *
	 * @param int $term_id Section or topic.
	 * @param int $limit   Most articles.
	 * @return list<int>
	 */
	public function get_in_term( int $term_id, int $limit ): array {
		return $this->articles->keep_listed( $this->lists->find_in_term( $term_id, $limit + 5 ), $limit );
	}

	/**
	 * Articles that belong to another one: chosen ones, then the same topics,
	 * then the same section.
	 *
	 * @param WP_Post   $post   The article.
	 * @param list<int> $chosen By hand.
	 * @param int       $main_section_id Its main section.
	 * @param int       $limit  Most articles.
	 * @return list<int>
	 */
	public function get_related( WP_Post $post, array $chosen, int $main_section_id, int $limit ): array {
		$ids    = $chosen;
		$topics = get_the_terms( $post, Terms::TOPIC );
		foreach ( is_array( $topics ) ? array_slice( $topics, 0, 3 ) : array() as $topic ) {
			$ids = array( ...$ids, ...$this->lists->find_in_term( $topic->term_id, $limit + 1 ) );
		}
		if ( $main_section_id && count( array_unique( $ids ) ) <= $limit ) {
			$ids = array( ...$ids, ...$this->lists->find_in_term( $main_section_id, $limit + 5 ) );
		}
		$ids = array_values( array_diff( array_unique( $ids ), array( $post->ID ) ) );
		return $this->articles->keep_listed( array_slice( $ids, 0, $limit * 2 ), $limit );
	}

	/**
	 * Topics with the most new articles of two days.
	 *
	 * @param int $limit Most topics.
	 * @return list<array{label: string, url: string}>
	 */
	public function get_trending_topics( int $limit ): array {
		$ids    = $this->prepared->get( 'trending_topics', 10 * MINUTE_IN_SECONDS, fn(): array => array_keys( $this->lists->find_busy_topics( gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ), 10 ) ) );
		$topics = array();
		_prime_term_caches( array_values( array_map( intval( ... ), $ids ) ), false );
		foreach ( array_slice( $ids, 0, $limit ) as $id ) {
			$topic = get_term( (int) $id, Terms::TOPIC );
			$url   = $topic instanceof WP_Term ? get_term_link( $topic ) : '';
			if ( $topic instanceof WP_Term && is_string( $url ) ) {
				$topics[] = array(
					'label' => Terms::get_name( $topic ),
					'url'   => $url,
				);
			}
		}
		return $topics;
	}

	/**
	 * The author of this page. Null on other pages.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_author(): ?array {
		return $this->author;
	}

	/**
	 * Whether WordPress asks for a list of articles for a page or feed.
	 *
	 * @param WP_Query $query A query.
	 */
	private static function is_reader_list( WP_Query $query ): bool {
		if ( ! $query->is_main_query() || is_admin() || $query->is_singular() || $query->is_404() || $query->is_preview() || $query->is_robots() || $query->is_favicon() || $query->is_comment_feed() ) {
			return false;
		}
		$type = $query->get( 'post_type' );
		if ( ! in_array( $type, array( '', 'post', array( 'post' ) ), true ) && ! ( 'any' === $type && $query->is_search() ) ) {
			return false;
		}
		return ( $query->is_home() && ! $query->is_posts_page && 'page' !== get_option( 'show_on_front' ) ) || $query->is_posts_page || ( $query->is_feed() && ! $query->is_archive() ) || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() || $query->is_search();
	}

	/**
	 * Finds the articles for WordPress.
	 *
	 * @param WP_Query $query What is wanted.
	 * @return list<int>|list<WP_Post>|null Null when WordPress must find them itself.
	 */
	private function answer( WP_Query $query ): ?array {
		$size                 = max( 1, (int) $query->get( 'posts_per_page' ) );
		$page                 = max( 1, (int) $query->get( 'paged' ) );
		$offset               = ( $page - 1 ) * $size;
		$term                 = $query->is_category() || $query->is_tag() ? $query->get_queried_object() : null;
		list( $from, $until ) = $query->is_date() ? self::read_period( $query ) : array( '', '' );
		if ( $query->is_search() ) {
			$found               = $this->search( $query, $term instanceof WP_Term && $query->is_category() ? $term->term_id : 0, $from, $until );
			list( $ids, $count ) = array( array_slice( $found, $offset, $size ), count( $found ) );
		} elseif ( $query->is_author() ) {
			$this->author = $this->find_author( $query );
			if ( ! $this->author ) {
				$user = '' === (string) $query->get( 'author_name' ) ? get_userdata( (int) $query->get( 'author' ) ) : get_user_by( 'slug', (string) $query->get( 'author_name' ) );
				if ( $user && ! AddArticleDetailsJob::is_finished() && ! $this->authors->has_profile( $user->ID ) && count_user_posts( $user->ID, 'post', true ) > 0 ) {
					// The profile is made in a moment. The address of an older newspaper works before that, too.
					return null;
				}
				$query->set_404();
				status_header( 404 );
				nocache_headers();
				return array();
			}
			$id    = $this->author['id'];
			$ids   = $this->lists->find_by_author( $id, $size, $offset );
			$count = $this->count( "author:{$id}", fn(): int => $this->lists->count_by_author( $id ) );
		} elseif ( $query->is_date() ) {
			if ( '' === $from ) {
				return null;
			}
			$ids   = $this->lists->find_newest( $size, $offset, $from, $until );
			$count = $this->count( "date:{$from}:{$until}", fn(): int => $this->lists->count_all( $from, $until ) );
		} elseif ( $term instanceof WP_Term ) {
			$ids   = $this->lists->find_in_term( $term->term_id, $size, $offset );
			$count = $this->count( "term:{$term->term_id}", fn(): int => $this->lists->count_in_term( $term->term_id ) );
		} elseif ( $query->is_category() || $query->is_tag() ) {
			return null;
		} else {
			list( 'ids' => $ids, 'count' => $count ) = $this->get_latest_page( '', $size, $page );
		}
		$has_days = $query->is_search() && '' !== $query->get( self::FROM_PARAMETER ) . $query->get( self::UNTIL_PARAMETER );
		if ( ! $count && ! $has_days && ! AddArticleDetailsJob::is_finished() ) {
			// Right after the start our lists do not know the older articles yet. WordPress does not know our two days.
			return null;
		}
		$query->found_posts   = max( 0, $count );
		$query->max_num_pages = max( 0, (int) ceil( $count / $size ) );
		$ids                  = $this->articles->keep_listed( $ids );
		return 'ids' === $query->get( 'fields' ) ? $ids : array_values( array_filter( array_map( get_post( ... ), $ids ), static fn( mixed $post ): bool => $post instanceof WP_Post ) );
	}

	/**
	 * Finds articles by words.
	 *
	 * @param WP_Query $query      The search.
	 * @param int      $section_id Only in this section. 0 for all.
	 * @param string   $from       First moment of a year, month or day in the address. Empty for none.
	 * @param string   $until      The moment after it.
	 * @return list<int>
	 */
	private function search( WP_Query $query, int $section_id, string $from, string $until ): array {
		$period = $query->get( self::PERIOD_PARAMETER );
		$first  = self::read_day( $query->get( self::FROM_PARAMETER ), 'today' );
		$next   = self::read_day( $query->get( self::UNTIL_PARAMETER ), 'tomorrow' );
		return $this->find_by_words( (string) $query->get( 's' ), $section_id, is_string( $period ) ? self::PERIODS[ $period ] ?? 0 : 0, '' === $first ? $from : $first, '' === $next ? $until : $next );
	}

	/**
	 * Start of a day of the newspaper, or of the next one, in UTC.
	 *
	 * @param mixed  $day   As in the address.
	 * @param string $which "today" or "tomorrow", seen from that day.
	 * @return string Empty when it is no day.
	 */
	private static function read_day( mixed $day, string $which ): string {
		if ( ! is_string( $day ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
			return '';
		}
		return gmdate( 'Y-m-d H:i:s', ( new DateTimeImmutable( $day, wp_timezone() ) )->modify( $which )->getTimestamp() );
	}

	/**
	 * Finds public articles by words.
	 *
	 * @param string $text       What was typed.
	 * @param int    $section_id Only in this section. 0 for all.
	 * @param int    $days       Only so new. 0 for all.
	 * @param string $from       Published at this moment or later, in UTC. Empty for all.
	 * @param string $until      Published before this moment. Empty for all.
	 * @return list<int>
	 */
	public function find_by_words( string $text, int $section_id = 0, int $days = 0, string $from = '', string $until = '' ): array {
		$text  = mb_strtolower( mb_substr( $text, 0, 100 ) );
		$words = array_values( array_filter( (array) preg_split( '/[^\p{L}\p{M}\p{N}]+/u', $text ) ) );
		$words = array_slice( array_map( strval( ... ), $words ), 0, 8 );
		if ( ! $words ) {
			return array();
		}
		// Whole hours, so the answer can be remembered.
		$from = max( $from, $days ? gmdate( 'Y-m-d H:00:00', time() - $days * DAY_IN_SECONDS ) : '' );
		$long = array_values( array_filter( $words, static fn( string $word ): bool => mb_strlen( $word ) > 2 ) );
		$key  = md5( implode( ' ', $words ) . "|{$section_id}|{$from}|{$until}" );
		return $this->cache->get_or_load( 'reader_search', $key, fn(): array => $long ? $this->lists->search( $long, $section_id, $from, $until ) : $this->lists->search_in_newest( $words, $section_id, $from, $until ), self::SECONDS );
	}

	/**
	 * The author that the address names.
	 *
	 * @param WP_Query $query The query.
	 * @return array<string, mixed>|null
	 */
	private function find_author( WP_Query $query ): ?array {
		$slug = (string) $query->get( 'author_name' );
		if ( '' === $slug ) {
			$user = get_userdata( (int) $query->get( 'author' ) );
			$slug = $user ? $user->user_nicename : '';
		}
		return '' === $slug ? null : $this->authors->find_by_slug( $slug );
	}

	/**
	 * First moment of a day, month or year and of the next one, in UTC.
	 *
	 * @param WP_Query $query The query.
	 * @return array{string, string} Empty when it asks for something else, such as an hour.
	 */
	private static function read_period( WP_Query $query ): array {
		$year  = (int) $query->get( 'year' );
		$month = (int) $query->get( 'monthnum' );
		$day   = (int) $query->get( 'day' );
		if ( $query->get( 'm' ) || $query->get( 'w' ) || '' !== (string) $query->get( 'hour' ) || ! $year || ! checkdate( $month ? $month : 1, $day ? $day : 1, $year ) ) {
			return array( '', '' );
		}
		$first = ( new DateTimeImmutable( 'now', wp_timezone() ) )->setDate( $year, $month ? $month : 1, $day ? $day : 1 )->setTime( 0, 0 );
		$next  = $first->modify( $day ? '+1 day' : ( $month ? '+1 month' : '+1 year' ) );
		return array( gmdate( 'Y-m-d H:i:s', $first->getTimestamp() ), gmdate( 'Y-m-d H:i:s', $next->getTimestamp() ) );
	}

	/**
	 * A number that may be some minutes old.
	 *
	 * @param string          $key  What is counted.
	 * @param callable(): int $count Counts it.
	 */
	private function count( string $key, callable $count ): int {
		return $this->cache->get_or_load( 'reader_counts', $key, $count, self::SECONDS );
	}

	/**
	 * Formats that readers see as one.
	 *
	 * @param string $format A format.
	 * @return list<string>
	 */
	private static function get_formats( string $format ): array {
		return 'opinion' === $format ? self::OPINION : array( $format );
	}
}
