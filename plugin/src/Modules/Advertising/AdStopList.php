<?php
/**
 * Tells browsers which campaigns have ended.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Data\PublicFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A small file that the web server gives out without PHP. So a paused campaign
 * disappears from pages that are kept in a cache, without clearing them.
 */
final class AdStopList {

	private const NAME = 'ad-stops';
	private const DAYS = 7;

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository $campaigns What was stopped.
	 * @param AdStatRepository   $stats     What was seen today.
	 * @param PublicFiles        $files     Writes it.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly AdStatRepository $stats,
		private readonly PublicFiles $files,
	) {
	}

	/**
	 * Writes it again.
	 */
	public function write(): void {
		$limits = array_filter( array_column( $this->campaigns->find_running( 0 ), 'daily_limit', 'id' ) );
		$today  = $this->stats->count_viewable( array_keys( $limits ), current_time( 'Y-m-d' ) );
		$full   = array_keys( array_filter( $limits, static fn( int $limit, int $id ): bool => ( $today[ $id ] ?? 0 ) >= $limit, ARRAY_FILTER_USE_BOTH ) );
		$this->files->write( self::NAME, array( ...$this->campaigns->find_stopped( self::DAYS ), ...$full ) );
	}

	/**
	 * Where browsers find it. Empty when it could not be written.
	 */
	public function get_url(): string {
		return $this->files->get_url( self::NAME );
	}
}
