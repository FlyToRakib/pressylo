<?php
/**
 * What a token is for.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A token for one purpose never works for another one.
 */
enum TokenPurpose: string {

	case EmailCode        = 'email_code';
	case SecondStep       = 'second_step';
	case PasskeyChallenge = 'passkey_challenge';
	case EmailChange      = 'email_change';

	/**
	 * How long it works.
	 *
	 * @return int Seconds.
	 */
	public function get_lifetime(): int {
		return match ( $this ) {
			self::EmailCode, self::SecondStep => 10 * MINUTE_IN_SECONDS,
			self::PasskeyChallenge            => 5 * MINUTE_IN_SECONDS,
			self::EmailChange                 => DAY_IN_SECONDS,
		};
	}
}
