<?php
/**
 * A passkey could not be accepted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The message is for the log. The person only learns that sign-in failed.
 */
final class PasskeyVerificationException extends \RuntimeException {
}
