<?php
/**
 * Something could not be encrypted or read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The message is safe to show.
 */
final class EncryptionException extends RuntimeException {
}
