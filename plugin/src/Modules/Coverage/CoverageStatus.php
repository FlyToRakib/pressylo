<?php
/**
 * Where special coverage stands.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An archived package keeps its page, but leaves the front page.
 */
enum CoverageStatus: string {
	case Draft     = 'draft';
	case Published = 'published';
	case Archived  = 'archived';
}
