<?php
/**
 * What kind of change an entry of the audit log is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each group is kept for its own time and seen by its own people.
 */
enum AuditGroup: string {

	case Editorial      = 'editorial';
	case Administration = 'administration';
	case Money          = 'money';
	case Security       = 'security';
}
