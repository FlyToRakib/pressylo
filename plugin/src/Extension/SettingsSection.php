<?php
/**
 * A group of settings.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stored in one option. The schema also gives the defaults.
 */
final readonly class SettingsSection extends Definition {

	/**
	 * What an add-on tells about it.
	 *
	 * @param string               $key    Unique name.
	 * @param string               $label  Name that people see.
	 * @param string               $module Module it belongs to.
	 * @param string               $permission Needed to see and change them.
	 * @param array<string, mixed> $schema JSON Schema of an object. "writeOnly" marks a secret.
	 * @param Closure|null         $check  fn( array $values, array $current ): void. Throws when settings do not fit together.
	 * @param bool                 $needs_step_up The person must confirm who they are before changing them.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public string $permission,
		public array $schema,
		public ?Closure $check = null,
		public bool $needs_step_up = false,
	) {
		parent::__construct( $key, $label, $module );
	}
}
