<?php
/**
 * Data that is removed after some time.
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
 * The owner decides after how long. See the plan, Section 22.5.
 */
final readonly class RetentionRule extends Definition {

	/**
	 * What a module tells about it.
	 *
	 * @param string                    $key         Unique name.
	 * @param string                    $label       Name that people see.
	 * @param string                    $module      Module it belongs to.
	 * @param int                       $usual_days  Days that data is kept when nobody chooses.
	 * @param Closure(string): int      $count_due   Gets a moment in UTC. How many records are older.
	 * @param Closure(string, int): int $delete_due  Gets a moment in UTC and the most records. Removes older ones and tells how many.
	 * @param int                       $fewest_days Never less than this.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public int $usual_days,
		public Closure $count_due,
		public Closure $delete_due,
		public int $fewest_days = 1,
	) {
		parent::__construct( $key, $label, $module );
	}
}
