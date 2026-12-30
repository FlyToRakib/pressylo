<?php
/**
 * A request to another server failed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The message is safe to show.
 */
final class OutsideRequestException extends RuntimeException {
}
