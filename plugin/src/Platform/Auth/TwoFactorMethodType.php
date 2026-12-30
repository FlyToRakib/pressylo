<?php
/**
 * Kinds of a second step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A passkey is not one of them: it replaces password and second step.
 */
enum TwoFactorMethodType: string {
	case AuthenticatorApp = 'authenticator_app';
	case EmailCode        = 'email_code';
	case RecoveryCode     = 'recovery_code';

	/**
	 * Kinds that a person sets up. Recovery codes come with the first one.
	 *
	 * @return list<string>
	 */
	public static function get_choices(): array {
		return array( self::AuthenticatorApp->value, self::EmailCode->value );
	}
}
