<?php
/**
 * A page as the editors want it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its layout, its zones in their order and the articles they put there.
 */
final readonly class PagePlan {

	/**
	 * One plan.
	 *
	 * @param string                                                                                   $layout     Key of the layout.
	 * @param array<string, ZonePlan>                                                                  $zones      By key, from top to bottom.
	 * @param array<string, list<array{article_id: int, headline: string, pinned_until: string|null}>> $placements Articles by zone.
	 * @param bool                                                                                     $is_arranged Whether an editor has arranged it.
	 */
	public function __construct(
		public string $layout,
		public array $zones,
		public array $placements,
		public bool $is_arranged,
	) {
	}

	/**
	 * Brings a saved version together with the present theme. Zones that this
	 * theme does not know are left out here, but stay in the version.
	 *
	 * @param PlannedPage                                                                              $page       The page.
	 * @param string                                                                                   $layout     Wanted layout.
	 * @param list<array<string, mixed>>                                                               $saved      Settings of zones in their order.
	 * @param array<string, list<array{article_id: int, headline: string, pinned_until: string|null}>> $placements Articles by zone.
	 */
	public static function create( PlannedPage $page, string $layout, array $saved, array $placements ): self {
		$layouts  = $page->get_layouts();
		$first    = $page->is_front() ? (string) get_theme_mod( 'front_page_layout', '' ) : '';
		$first    = isset( $layouts[ $first ] ) ? $first : (string) array_key_first( $layouts );
		$layout   = isset( $layouts[ $layout ] ) ? $layout : $first;
		$settings = array_column( $saved, null, 'key' );
		$places   = array_flip( array_keys( $settings ) );
		$fixed    = array();
		$movable  = array();
		$place    = -1;
		foreach ( (array) ( $layouts[ $layout ]['zones'] ?? array() ) as $declared ) {
			if ( ! is_array( $declared ) || ! is_string( $declared['key'] ?? null ) ) {
				continue;
			}
			$zone = ZonePlan::join( $declared, $settings[ $declared['key'] ] ?? array() );
			if ( ! $zone->is_movable ) {
				$fixed[ $zone->key ] = $zone;
				continue;
			}
			// A zone that was not there when the page was arranged follows the one before it.
			$place     = $places[ $zone->key ] ?? $place;
			$movable[] = array( $place, isset( $places[ $zone->key ] ) ? 0 : 1, count( $movable ), $zone );
		}
		usort( $movable, static fn( array $one, array $two ): int => array_slice( $one, 0, 3 ) <=> array_slice( $two, 0, 3 ) );
		$zones = $fixed;
		foreach ( $movable as $entry ) {
			$zones[ $entry[3]->key ] = $entry[3];
		}
		return new self( $layout, $zones, $placements, (bool) $saved );
	}
}
