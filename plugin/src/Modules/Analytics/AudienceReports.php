<?php
/**
 * Numbers about readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Cache\PreparedLists;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything is counted by day, so no report looks at single visits.
 */
final class AudienceReports {

	private const SECONDS  = 5 * MINUTE_IN_SECONDS;
	private const ARTICLES = 100;
	private const LINES    = 20;
	private const NOW      = 30 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ArticleStatRepository  $articles  Readers of each day.
	 * @param ReferrerStatRepository $referrers Where they came from.
	 * @param RecentViewRepository   $recent    Views of the last minutes.
	 * @param SearchTermRepository   $terms     What they looked for.
	 * @param VisitCounting          $settings  Whether visits are counted.
	 * @param PreparedLists          $lists     Keeps reports for some minutes.
	 */
	public function __construct(
		private readonly ArticleStatRepository $articles,
		private readonly ReferrerStatRepository $referrers,
		private readonly RecentViewRepository $recent,
		private readonly SearchTermRepository $terms,
		private readonly VisitCounting $settings,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * Schema of one line.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_line_fields(): array {
		return array(
			'key'             => array( 'type' => 'string' ),
			'label'           => array( 'type' => 'string' ),
			'views'           => array( 'type' => 'integer' ),
			'visits'          => array( 'type' => 'integer' ),
			'average_seconds' => array( 'type' => 'integer' ),
			'average_depth'   => array( 'type' => 'integer' ),
			'phone_percent'   => array( 'type' => 'integer' ),
		);
	}

	/**
	 * Schema of where readers came from.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_source_fields(): array {
		return array(
			'key'   => array( 'type' => 'string' ),
			'label' => array( 'type' => 'string' ),
			'views' => array( 'type' => 'integer' ),
		);
	}

	/**
	 * Schema of the overview.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_overview_fields(): array {
		$lines = InputFields::describe_list( self::get_line_fields() );
		return array(
			'is_counting' => array( 'type' => 'boolean' ),
			'is_estimate' => array( 'type' => 'boolean' ),
			'now'         => array( 'type' => 'integer' ),
			'total'       => InputFields::describe( self::get_line_fields() ),
			'before'      => InputFields::describe( self::get_line_fields() ),
			'days'        => $lines,
			'articles'    => $lines,
			'sections'    => $lines,
			'formats'     => $lines,
			'authors'     => $lines,
			'sources'     => InputFields::describe_list( self::get_source_fields() ),
			'terms'       => InputFields::describe_list(
				array(
					'term'     => array( 'type' => 'string' ),
					'searches' => array( 'type' => 'integer' ),
				)
			),
		);
	}

	/**
	 * How the whole newspaper, or the part of a person, is read.
	 *
	 * @param string      $from        First day.
	 * @param string      $until       Last day.
	 * @param AccessScope $scope       What the person may see.
	 * @param bool        $has_authors Whether numbers of colleagues may be shown.
	 * @return array<string, mixed>
	 */
	public function make_overview( string $from, string $until, AccessScope $scope, bool $has_authors ): array {
		$parts = array_map( $scope->get_ids( ... ), array( 'own', 'section', 'desk' ) );
		$name  = 'audience:' . md5( (string) wp_json_encode( array( $from, $until, $scope->is_everything, $parts, $has_authors ) ) );
		$lists = $this->lists->get(
			$name,
			self::SECONDS,
			function () use ( $from, $until, $scope, $has_authors ): array {
				$days  = 1 + (int) round( ( strtotime( $until ) - strtotime( $from ) ) / DAY_IN_SECONDS );
				$shift = static fn( string $day ): string => gmdate( 'Y-m-d', (int) strtotime( "{$day} -{$days} days UTC" ) );
				$find  = fn( string $part, int $limit ): array => array_map( self::describe_line( ... ), $this->articles->sum( $part, $from, $until, $scope, 0, $limit ) );
				$rows  = $this->articles->sum( 'day', $from, $until, $scope );
				return array(
					'total'    => self::add_up( $rows ),
					'before'   => self::add_up( $this->articles->sum( 'day', $shift( $from ), $shift( $until ), $scope ) ),
					'days'     => array_map( self::describe_line( ... ), $rows ),
					'articles' => self::add_labels( $find( 'article', self::ARTICLES ), 'article' ),
					'sections' => self::add_labels( $find( 'section', self::LINES ), 'section' ),
					'formats'  => self::add_labels( $find( 'format', self::LINES ), 'format' ),
					'authors'  => $has_authors ? self::add_labels( $find( 'author', self::LINES ), 'author' ) : array(),
					'sources'  => $this->referrers->sum( $from, $until, $scope ),
					'terms'    => $scope->is_everything ? $this->terms->find_most( $from, $until, self::LINES ) : array(),
				);
			}
		);
		return array(
			'is_counting' => $this->settings->is_on(),
			'is_estimate' => $this->settings->get_step() > 1,
			'now'         => $this->recent->count_since( gmdate( 'Y-m-d H:i:s', time() - self::NOW ), $scope ),
		) + $lists;
	}

	/**
	 * How one article is read.
	 *
	 * @param int    $article_id The article.
	 * @param string $from       First day.
	 * @param string $until      Last day.
	 * @return array<string, mixed>
	 */
	public function make_article_report( int $article_id, string $from, string $until ): array {
		$rows = $this->articles->sum( 'day', $from, $until, AccessScope::everything(), $article_id );
		return array(
			'is_counting' => $this->settings->is_on(),
			'is_estimate' => $this->settings->get_step() > 1,
			'total'       => self::add_up( $rows ),
			'days'        => array_map( self::describe_line( ... ), $rows ),
			'sources'     => $this->referrers->sum( $from, $until, AccessScope::everything(), $article_id ),
		);
	}

	/**
	 * One line with averages.
	 *
	 * @param array{key: string, views: int, visits: int, seconds: int, depth: int, phones: int} $row Sums.
	 * @return array{key: string, label: string, views: int, visits: int, average_seconds: int, average_depth: int, phone_percent: int}
	 */
	private static function describe_line( array $row ): array {
		$views = max( 1, $row['views'] );
		return array(
			'key'             => $row['key'],
			'label'           => '',
			'views'           => $row['views'],
			'visits'          => $row['visits'],
			'average_seconds' => (int) round( $row['seconds'] / $views ),
			'average_depth'   => min( 100, (int) round( $row['depth'] / $views ) ),
			'phone_percent'   => min( 100, (int) round( 100 * $row['phones'] / $views ) ),
		);
	}

	/**
	 * All lines as one.
	 *
	 * @param list<array{key: string, views: int, visits: int, seconds: int, depth: int, phones: int}> $rows Sums.
	 * @return array{key: string, label: string, views: int, visits: int, average_seconds: int, average_depth: int, phone_percent: int}
	 */
	private static function add_up( array $rows ): array {
		return self::describe_line(
			array(
				'key'     => '',
				'views'   => (int) array_sum( array_column( $rows, 'views' ) ),
				'visits'  => (int) array_sum( array_column( $rows, 'visits' ) ),
				'seconds' => (int) array_sum( array_column( $rows, 'seconds' ) ),
				'depth'   => (int) array_sum( array_column( $rows, 'depth' ) ),
				'phones'  => (int) array_sum( array_column( $rows, 'phones' ) ),
			)
		);
	}

	/**
	 * Adds names to numbers.
	 *
	 * @param list<array<string, mixed>> $lines Each with "key".
	 * @param string                     $part  "article", "section", "desk", "author" or "format".
	 * @return list<array<string, mixed>>
	 */
	public static function add_labels( array $lines, string $part ): array {
		$ids = array_map( intval( ... ), array_column( $lines, 'key' ) );
		if ( $ids && 'article' === $part ) {
			_prime_post_caches( $ids, false, false );
		} elseif ( $ids && 'author' === $part ) {
			cache_users( $ids );
		}
		return array_map(
			static function ( array $line ) use ( $part ): array {
				$id   = (int) $line['key'];
				$name = match ( $part ) {
					'article' => wp_specialchars_decode( (string) get_post_field( 'post_title', $id ), ENT_QUOTES ),
					'section' => $id ? self::name_section( $id ) : '',
					'author'  => get_userdata( $id )->display_name ?? '',
					default   => StoryFormat::tryFrom( $line['key'] )?->get_label() ?? '',
				};
				return array( 'label' => '' === $name ? __( 'Without name', 'pressylo' ) : $name ) + $line;
			},
			$lines
		);
	}

	/**
	 * Name of a section. It may have been deleted since.
	 *
	 * @param int $id The section.
	 */
	private static function name_section( int $id ): string {
		$section = get_term( $id, Terms::SECTION );
		return $section instanceof WP_Term ? Terms::get_name( $section ) : '';
	}
}
