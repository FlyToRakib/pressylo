<?php
/**
 * Where a request came from.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Written into every entry of the audit log.
 */
enum Surface: string {

	case Newsroom       = 'newsroom';
	case WordPressAdmin = 'wp_admin';
	case Api            = 'api';
	case Mcp            = 'mcp';
	case Ai             = 'ai';
	case Automation     = 'automation';
	case Import         = 'import';
	case System         = 'system';
}
