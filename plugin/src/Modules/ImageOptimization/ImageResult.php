<?php
/**
 * What came of an older image.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the numbers that people see.
 */
enum ImageResult: string {
	/**
	 * It has light files now.
	 */
	case Optimized = 'optimized';

	/**
	 * It had them already, or needs none.
	 */
	case Ready = 'ready';

	/**
	 * It stays as it was, because something did not work.
	 */
	case Skipped = 'skipped';
}
