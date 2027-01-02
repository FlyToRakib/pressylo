<?php
/**
 * How good light images look.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Less quality makes smaller files.
 */
enum ImageQuality: string {
	case Smaller  = 'smaller';
	case Balanced = 'balanced';
	case Best     = 'best';

	/**
	 * Quality of a WebP file, from 1 to 100.
	 */
	public function get_number(): int {
		return match ( $this ) {
			self::Smaller  => 74,
			self::Balanced => 82,
			self::Best     => 90,
		};
	}
}
