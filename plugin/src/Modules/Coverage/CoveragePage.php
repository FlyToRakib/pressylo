<?php
/**
 * Pages of special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPageView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/coverage/" for all packages, "/coverage/election-2027/" for one.
 */
final class CoveragePage implements PublicPage {

	private const PER_PAGE = 24;

	/**
	 * What is needed.
	 *
	 * @param PublicCoverage $coverage What readers may see.
	 */
	public function __construct( private readonly PublicCoverage $coverage ) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'coverage';
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return 'coverage';
	}

	/**
	 * What it shows.
	 *
	 * @param string $path One package, or empty for all.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		if ( '' === $path ) {
			$packages = $this->coverage->find_all( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
			return ! $packages && $page > 1 ? null : new PublicPageView(
				__( 'Special coverage', 'pressylo' ),
				array(
					'package'  => array(),
					'packages' => $packages,
					'has_more' => self::PER_PAGE === count( $packages ),
				),
				is_indexed: array() !== $packages
			);
		}
		$package = 1 === $page ? $this->coverage->find( $path ) : null;
		return $package ? new PublicPageView(
			$package['title'],
			array(
				'package'  => $package,
				'packages' => array(),
				'has_more' => false,
			),
			$package['articles'],
			count( $package['articles'] ),
			is_indexed: true
		) : null;
	}
}
