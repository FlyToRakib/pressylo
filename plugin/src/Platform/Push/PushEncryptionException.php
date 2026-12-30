<?php
/**
 * A push message could not be prepared.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The browser's data is damaged, or the server's OpenSSL refused to work.
 */
final class PushEncryptionException extends \RuntimeException {
}
