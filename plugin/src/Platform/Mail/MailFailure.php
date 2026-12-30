<?php
/**
 * An email was not taken by the mail server.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says whether the address itself is wrong. Then trying again is no use.
 */
final class MailFailure extends RuntimeException {

	/**
	 * What went wrong.
	 *
	 * @param string $reason           Words of the mail server.
	 * @param bool   $is_address_wrong Whether the address does not exist.
	 */
	public function __construct( string $reason, public readonly bool $is_address_wrong = false ) {
		parent::__construct( $reason );
	}
}
