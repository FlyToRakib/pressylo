<?php
/**
 * What a version of a page is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A version is prepared, then live, then old.
 */
enum FrontPageStatus: string {
	case Draft     = 'draft';
	case Scheduled = 'scheduled';
	case Live      = 'live';
	case Old       = 'old';
}
