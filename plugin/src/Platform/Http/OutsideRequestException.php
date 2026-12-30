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

	/**
	 * What went wrong.
	 *
	 * @param string $message    What a person reads.
	 * @param bool   $is_unclear Whether the service may have done what we asked for.
	 */
	public function __construct( string $message, public readonly bool $is_unclear = false ) {
		parent::__construct( $message );
	}
}
