<?php
/**
 * Pages of the e-paper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Brand\DateLine;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/e-paper/" for the newest, "/e-paper/2026-12/" for a month and
 * "/e-paper/2026-12-30/" for one edition.
 */
final class EpaperPage implements PublicPage {

	private const PER_PAGE = 24;

	/**
	 * What is needed.
	 *
	 * @param PublicEpaper $epaper What readers may see.
	 */
	public function __construct( private readonly PublicEpaper $epaper ) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'epaper';
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return 'e-paper';
	}

	/**
	 * What it shows.
	 *
	 * @param string $path A month, an edition, or empty for the newest.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		if ( '' === $path || 1 === preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/D', $path ) ) {
			$editions = $this->epaper->find_all( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE, $path );
			/* translators: %s: a month, e.g. "December 2026". */
			$title  = '' === $path ? __( 'E-paper', 'pressylo' ) : sprintf( __( 'E-paper: %s', 'pressylo' ), DateLine::write_digits( (string) mysql2date( 'F Y', "{$path}-01 12:00:00" ) ) );
			$months = $this->epaper->list_months();
			$shown  = '' === $path ? $months[0]['key'] ?? '' : $path;
			return ! $editions && ( $page > 1 || '' !== $path ) ? null : new PublicPageView(
				$title,
				array(
					'edition'  => array(),
					'editions' => $editions,
					'months'   => $months,
					'month'    => $path,
					'calendar' => array(
						'month' => $shown,
						'days'  => '' === $shown ? array() : $this->epaper->list_days( $shown ),
					),
					'has_more' => self::PER_PAGE === count( $editions ),
				),
				is_indexed: '' === $path
			);
		}
		$is_day  = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}(-.+)?$/D', $path );
		$edition = $is_day && 1 === $page ? $this->epaper->find( $path ) : null;
		return $edition ? new PublicPageView(
			/* translators: %s: day of an edition. */
			sprintf( __( 'E-paper: %s', 'pressylo' ), $edition['title'] ),
			array(
				'edition'  => $edition,
				'editions' => array(),
				'months'   => array(),
				'month'    => '',
				'calendar' => array(
					'month' => '',
					'days'  => array(),
				),
				'has_more' => false,
			),
			is_indexed: true
		) : null;
	}
}
