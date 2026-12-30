<?php
/**
 * What every definition of an add-on has.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name, label and module.
 */
abstract readonly class Definition implements Registrable {

	/**
	 * The common part.
	 *
	 * @param string $key    Unique name.
	 * @param string $label  Name that people see.
	 * @param string $module Module it belongs to.
	 */
	public function __construct(
		public string $key,
		public string $label,
		public string $module,
	) {
	}

	/**
	 * Unique name inside its registry.
	 *
	 * @return string
	 */
	public function get_key(): string {
		return $this->key;
	}
}
