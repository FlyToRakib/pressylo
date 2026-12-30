<?php
/**
 * A step had nothing to do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its message tells why. It is not an error.
 */
final class StepSkipped extends RuntimeException {
}
