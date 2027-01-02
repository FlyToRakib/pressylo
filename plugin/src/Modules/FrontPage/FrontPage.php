<?php
/**
 * Front page and section pages for the theme.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Newsroom\NewsroomPage;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The finished page is prepared, so a reader never waits for it.
 */
final class FrontPage {

	/**
	 * How long a page is fresh when nothing happens.
	 */
	private const SECONDS = MINUTE_IN_SECONDS;

	/**
	 * Zones whose heading leads to a list of our own.
	 */
	private const ZONE_PAGES = array(
		'latest'  => '',
		'video'   => 'video',
		'audio'   => 'audio',
		'gallery' => 'gallery',
		'opinion' => 'opinion',
	);

	/**
	 * Parameter of a page that shows what is being prepared.
	 */
	private const PREVIEW = 'pressylo_plan_key';

	private const NONCE = 'pressylo_plan_preview';

	/**
	 * Pages that this request shows as they are being prepared.
	 *
	 * @var AccessScope|null
	 */
	private ?AccessScope $preview_scope = null;

	/**
	 * What is needed.
	 *
	 * @param PagePlans      $plans    What the editors want.
	 * @param PageFiller     $filler   Chooses the articles.
	 * @param PublicArticles $articles Checks articles.
	 * @param PreparedLists  $prepared Keeps the finished page.
	 * @param PublicPages    $pages    Addresses.
	 * @param Policy         $policy   Who may see a preview.
	 */
	public function __construct(
		private readonly PagePlans $plans,
		private readonly PageFiller $filler,
		private readonly PublicArticles $articles,
		private readonly PreparedLists $prepared,
		private readonly PublicPages $pages,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Lets editors look at what they prepare.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked when it is read.
		if ( isset( $_GET[ self::PREVIEW ] ) ) {
			add_action( 'init', static fn() => $container->get( self::class )->start_preview(), 20 );
		}
	}

	/**
	 * Address of a page as it is being prepared.
	 *
	 * @param PlannedPage $page The page.
	 */
	public static function get_preview_url( PlannedPage $page ): string {
		return add_query_arg( self::PREVIEW, wp_create_nonce( self::NONCE ), $page->get_url() );
	}

	/**
	 * Shows what is being prepared, only to people who arrange the page.
	 */
	private function start_preview(): void {
		$key   = isset( $_GET[ self::PREVIEW ] ) && is_string( $_GET[ self::PREVIEW ] ) ? sanitize_key( $_GET[ self::PREVIEW ] ) : '';
		$actor = Actor::from_request( Surface::WordPressAdmin );
		if ( ! wp_verify_nonce( $key, self::NONCE ) || ! $this->policy->can( $actor, 'manage_front_page' ) ) {
			return;
		}
		$this->preview_scope = $this->policy->get_scope( $actor, 'manage_front_page' );
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		NewsroomPage::forbid_caching();
	}

	/**
	 * The zones of a page in their order.
	 *
	 * @param PlannedPage $page The page.
	 * @return array{layout: string, is_arranged: bool, zones: array<string, array<string, mixed>>} Each zone with "label", "url", "look", "articles", "headlines" and "coverage_id".
	 */
	public function get( PlannedPage $page ): array {
		$is_preview = $this->preview_scope && $page->is_inside( $this->preview_scope );
		$make       = fn(): array => $this->make( $page, $is_preview ? $this->plans->get_prepared( $page ) : $this->plans->get_live( $page ) );
		$found      = $is_preview ? $make() : $this->prepared->get( "page:{$page->key}:" . get_stylesheet() . ':' . get_theme_mod( 'front_page_layout', '' ), self::SECONDS, $make );
		// The page may be some minutes old. What was taken away since then disappears here.
		$ids    = array_values( array_unique( array_merge( array(), ...array_column( $found['zones'], 'articles' ) ) ) );
		$listed = array_flip( $this->articles->keep_listed( array_values( array_map( intval( ... ), $ids ) ) ) );
		$zones  = array();
		foreach ( $found['zones'] as $key => $zone ) {
			$articles = array_values( array_filter( $zone['articles'], static fn( int $id ): bool => isset( $listed[ $id ] ) ) );
			if ( ! $articles && $zone['articles'] ) {
				continue;
			}
			$zones[ $key ] = array( 'articles' => $articles ) + $zone;
		}
		return array(
			'layout'      => (string) $found['layout'],
			'is_arranged' => (bool) $found['is_arranged'],
			'zones'       => $zones,
		);
	}

	/**
	 * Fills a page.
	 *
	 * @param PlannedPage $page The page.
	 * @param PagePlan    $plan What the editors want.
	 * @return array{layout: string, is_arranged: bool, zones: array<string, array<string, mixed>>}
	 */
	private function make( PlannedPage $page, PagePlan $plan ): array {
		$zones = array();
		foreach ( $this->filler->fill( $page, $plan ) as $key => $part ) {
			$zone          = $plan->zones[ $key ];
			$section       = $part['section_id'] ? PublicArticles::describe_section( $part['section_id'] ) : null;
			$label         = '' === $zone->name ? $section['name'] ?? $zone->label : $zone->name;
			$zones[ $key ] = array(
				'label'       => $label,
				'url'         => $section['url'] ?? ( isset( self::ZONE_PAGES[ $key ] ) && $page->is_front() ? $this->pages->get_url( 'latest', self::ZONE_PAGES[ $key ] ) : '' ),
				'look'        => $zone->look,
				'articles'    => $part['articles'],
				'headlines'   => $part['headlines'],
				'coverage_id' => $part['coverage_id'],
				'count'       => $zone->count,
			);
		}
		/**
		 * Lets a module fill its own zone, e.g. special coverage.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, array<string, mixed>> $zones Zones by key.
		 * @param PagePlan                            $plan  What the editors want.
		 */
		$filled = apply_filters( 'pressylo_page_zones', $zones, $plan );
		$zones  = array_filter( is_array( $filled ) ? $filled : $zones, static fn( array $zone, string $key ): bool => $zone['articles'] || ZonePlan::COVERAGE !== $plan->zones[ $key ]->fill_mode, ARRAY_FILTER_USE_BOTH );
		return array(
			'layout'      => $plan->layout,
			'is_arranged' => $plan->is_arranged,
			'zones'       => $zones,
		);
	}
}
