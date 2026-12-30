<?php
/**
 * A kind of record.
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
 * Lets the history, comments and files belong to records of any module.
 */
final readonly class RecordType extends Definition {

	/**
	 * What a module tells about it.
	 *
	 * @param string                                  $key        Unique name.
	 * @param string                                  $label      Name that people see.
	 * @param string                                  $module     Module it belongs to.
	 * @param string                                  $permission Needed to open such a record.
	 * @param Closure(int): (array<string, int>|null) $find_scope Where a record belongs, e.g. its section. Null when there is no such record.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public string $permission,
		public Closure $find_scope,
	) {
		parent::__construct( $key, $label, $module );
	}
}
