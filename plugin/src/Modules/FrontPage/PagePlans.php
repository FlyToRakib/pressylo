<?php
/**
 * Arranging the front page and section pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\EditConflictException;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Changes are prepared in one version and go live together.
 */
final class PagePlans {

	/**
	 * What is needed.
	 *
	 * @param Database                     $database   For work that belongs together.
	 * @param FrontPageVersionRepository   $versions   Versions of pages.
	 * @param FrontPagePlacementRepository $placements Articles in zones.
	 * @param PreparedLists                $lists      What readers get.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly FrontPageVersionRepository $versions,
		private readonly FrontPagePlacementRepository $placements,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * What readers see.
	 *
	 * @param PlannedPage $page The page.
	 */
	public function get_live( PlannedPage $page ): PagePlan {
		return $this->read( $page, $this->versions->find_live( $page->key ) );
	}

	/**
	 * What is being prepared, or else what readers see.
	 *
	 * @param PlannedPage $page The page.
	 */
	public function get_prepared( PlannedPage $page ): PagePlan {
		return $this->read( $page, $this->versions->find_prepared( $page->key ) ?? $this->versions->find_live( $page->key ) );
	}

	/**
	 * The plan of a version.
	 *
	 * @param PlannedPage               $page The page.
	 * @param array<string, mixed>|null $row  The version. Null for a page that nobody arranged.
	 */
	private function read( PlannedPage $page, ?array $row ): PagePlan {
		return PagePlan::create( $page, $row['layout_key'] ?? '', $row['zone_settings'] ?? array(), $row ? $this->placements->find_for_version( $row['id'] ) : array() );
	}

	/**
	 * Saves what an editor is preparing.
	 *
	 * @param PlannedPage                                                                                      $page       The page.
	 * @param int                                                                                              $version    Version that the person has seen. 0 when there was none.
	 * @param PagePlan                                                                                         $plan       The new plan.
	 * @param int                                                                                              $user_id    Who prepares it.
	 * @return array<string, mixed> The version.
	 * @throws EditConflictException When somebody else began to prepare the page.
	 */
	public function save( PlannedPage $page, int $version, PagePlan $plan, int $user_id ): array {
		$row   = $this->versions->find_prepared( $page->key );
		$known = $row ?? $this->versions->find_live( $page->key );
		if ( $row ? $row['lock_version'] !== $version : 0 !== $version ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( $row ?? array() );
		}
		$settings = array_map( static fn( ZonePlan $zone ): array => $zone->to_saved(), array_values( $plan->zones ) );
		// Zones of another layout or theme wait for their return.
		foreach ( $known['zone_settings'] ?? array() as $old ) {
			if ( ! isset( $plan->zones[ $old['key'] ] ) ) {
				$settings[] = $old;
			}
		}
		$placements = $plan->placements + array_diff_key( $known ? $this->placements->find_for_version( $known['id'] ) : array(), $plan->zones );
		$values     = array(
			'layout_key'    => $plan->layout,
			'zone_settings' => $settings,
			'status'        => FrontPageStatus::Draft->value,
			'goes_live_at'  => null,
		);
		if ( $row ) {
			$this->versions->update( $row['id'], $values, $row['lock_version'] );
			$id = $row['id'];
		} else {
			$id = $this->versions->insert(
				$values + array(
					'page_key'     => $page->key,
					'published_by' => 0,
				),
				$user_id
			);
		}
		$this->placements->replace( $id, $placements );
		return $this->versions->find( $id, AccessScope::everything() ) ?? array();
	}

	/**
	 * Lets a prepared version wait for its moment.
	 *
	 * @param array<string, mixed> $row    The version.
	 * @param string               $moment In UTC.
	 */
	public function schedule( array $row, string $moment ): void {
		$this->versions->update(
			$row['id'],
			array(
				'status'       => FrontPageStatus::Scheduled->value,
				'goes_live_at' => $moment,
			),
			$row['lock_version']
		);
	}

	/**
	 * Shows a prepared version to readers.
	 *
	 * @param array<string, mixed> $row     The version.
	 * @param int                  $user_id Who publishes it.
	 */
	public function publish( array $row, int $user_id ): void {
		$this->versions->retire_live( $row['page_key'] );
		$this->versions->update(
			$row['id'],
			array(
				'status'       => FrontPageStatus::Live->value,
				'goes_live_at' => null,
				'published_at' => gmdate( 'Y-m-d H:i:s' ),
				'published_by' => $user_id,
			),
			$row['lock_version']
		);
		$this->versions->delete_old( $row['page_key'] );
		$this->lists->mark_as_old();
	}

	/**
	 * Shows an old version again. What was being prepared stays.
	 *
	 * @param array<string, mixed> $old     The version.
	 * @param int                  $user_id Who wants it.
	 */
	public function restore( array $old, int $user_id ): void {
		$id = $this->versions->insert(
			array(
				'page_key'      => $old['page_key'],
				'layout_key'    => $old['layout_key'],
				'zone_settings' => $old['zone_settings'],
				'status'        => FrontPageStatus::Old->value,
				'published_by'  => $user_id,
			),
			$user_id
		);
		$this->placements->replace( $id, $this->placements->find_for_version( $old['id'] ) );
		$this->publish( $this->versions->find( $id, AccessScope::everything() ) ?? array(), $user_id );
	}

	/**
	 * Publishes what is due, and refreshes pages from which a pin has gone.
	 */
	public function do_what_is_due(): void {
		foreach ( $this->versions->find_due() as $row ) {
			$this->database->run_transaction( fn() => $this->publish( $row, $row['created_by'] ) );
			Events::send(
				'front_page_published',
				array( 'page_key' => $row['page_key'] ),
				Actor::for_system()
			);
		}
		if ( $this->placements->has_pin_ended_since( gmdate( 'Y-m-d H:i:s', time() - 2 * MINUTE_IN_SECONDS ) ) ) {
			$this->lists->mark_as_old();
		}
	}
}
