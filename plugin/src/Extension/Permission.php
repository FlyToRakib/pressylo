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

	/**
	 * What an add-on tells about it.
	 *
	 * @param string $key           Unique name.
	 * @param string $label         Name that people see.
	 * @param string $module        Module it belongs to.
	 * @param bool   $ignores_scope It is about no records, e.g. "access_newsroom". So a role that is limited to some sections has it completely.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public bool $ignores_scope = false,
	) {
		parent::__construct( $key, $label, $module );
	}
}
