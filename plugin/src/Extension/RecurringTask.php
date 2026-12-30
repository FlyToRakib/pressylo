<?php
/**
 * Work that is done again and again.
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
 * One that fails never stops the others.
 */
final readonly class RecurringTask extends Definition {

	/**
	 * What an add-on tells about it.
	 *
	 * @param string          $key    Unique name.
	 * @param string          $label  Name that people see.
	 * @param string          $module Module it belongs to.
	 * @param string          $interval minute, hour or day.
	 * @param Closure(): void $run The work.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public string $interval,
		public Closure $run,
	) {
		parent::__construct( $key, $label, $module );
	}
}
