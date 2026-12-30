<?php
/**
 * Something with a unique name.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that goes into a registry.
 */
interface Registrable {

	/**
	 * Unique name inside its registry.
	 *
	 * @return string
	 */
	public function get_key(): string;
}
