<?php
/**
 * One thing a person may be allowed to do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example "manage_settings". WordPress knows it as "pressylo_manage_settings".
 */
final readonly class Permission extends Definition {
}
