<?php
/**
 * Something that Health looks at.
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
 * Tells the Owner what is wrong and how to repair it.
 */
final readonly class HealthCheck extends Definition {

	/**
	 * What an add-on tells about it.
	 *
	 * @param string                  $key    Unique name.
	 * @param string                  $label  Name that people see.
	 * @param string                  $module Module it belongs to.
	 * @param Closure(): list<string> $find_problems Returns one sentence for each problem.
	 * @param bool                    $is_advice Something to set up, nothing is broken.
	 */
	public function __construct(
		string $key,
		string $label,
		string $module,
		public Closure $find_problems,
		public bool $is_advice = false,
	) {
		parent::__construct( $key, $label, $module );
	}
}
