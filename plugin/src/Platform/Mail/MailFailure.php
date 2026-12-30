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
	 * @param bool   $wants_reserve    Whether it was surely not sent and another way may work.
	 * @param bool   $is_unclear       Whether nobody knows if it was sent.
	 * @param bool   $is_key_wrong     Whether the service must be connected again.
	 */
	public function __construct( string $reason, public readonly bool $is_address_wrong = false, public readonly bool $wants_reserve = false, public readonly bool $is_unclear = false, public readonly bool $is_key_wrong = false ) {
		parent::__construct( $reason );
	}
}
