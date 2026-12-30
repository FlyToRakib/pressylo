<?php
/**
 * Emails about accounts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use WP_User;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sent through wp_mail(), so every email plugin works. A link never signs
 * anybody in: it only lets the person choose a password.
 */
final class AccountMailer {

	/**
	 * Sends the code of the second step.
	 *
	 * @param WP_User $user Who.
	 * @param string  $code Six digits.
	 * @return bool Whether the email has left.
	 */
	public function send_code( WP_User $user, string $code ): bool {
		return $this->send(
			$user,
			/* translators: 1: code, 2: name of the website. */
			__( '%1$s is your code for %2$s', 'pressylo' ),
			/* translators: 1: code, 2: name of the website. */
			__( "Your code for signing in to %2\$s:\n\n%1\$s\n\nIt works for ten minutes. Never give it to anybody. If you did not try to sign in, change your password.", 'pressylo' ),
			$code
		);
	}

	/**
	 * Sends the link with which somebody new chooses a password.
	 *
	 * @param WP_User $user Who.
	 * @return bool Whether the email has left.
	 */
	public function send_invitation( WP_User $user ): bool {
		return $this->send(
			$user,
			/* translators: 2: name of the website. */
			__( 'Your account at %2$s', 'pressylo' ),
			/* translators: 1: address of the page, 2: name of the website, 3: username. */
			__( "You have an account at %2\$s now. Your username is %3\$s.\n\nPlease choose a password here:\n\n%1\$s\n\nThe link works for one day. Afterwards, ask for a new invitation, or use \"Lost your password?\" on the sign-in page.", 'pressylo' ),
			self::create_password_link( $user ),
			$user->user_login
		);
	}

	/**
	 * Sends the link for a new password.
	 *
	 * @param WP_User $user Who.
	 * @return bool Whether the email has left.
	 */
	public function send_password_reset( WP_User $user ): bool {
		return $this->send(
			$user,
			/* translators: 2: name of the website. */
			__( 'New password for %2$s', 'pressylo' ),
			/* translators: 1: address of the page, 2: name of the website, 3: username. */
			__( "Somebody asked for a new password for your account %3\$s at %2\$s.\n\nChoose it here:\n\n%1\$s\n\nThe link works for one day. If it was not you, do nothing: your password stays as it is.", 'pressylo' ),
			self::create_password_link( $user ),
			$user->user_login
		);
	}

	/**
	 * Sends one email.
	 *
	 * @param WP_User $user      Who.
	 * @param string  $subject   With places for the values.
	 * @param string  $text      With places for the values.
	 * @param string  $main      Code or address.
	 * @param string  ...$others More values.
	 */
	private function send( WP_User $user, string $subject, string $text, string $main, string ...$others ): bool {
		if ( '' === $user->user_email || '' === $main ) {
			return false;
		}
		$site_name  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$has_locale = switch_to_user_locale( $user->ID );
		try {
			$subject = vsprintf( $subject, array( $main, $site_name, ...$others ) );
			return wp_mail( $user->user_email, (string) preg_replace( '/[\r\n]+/', ' ', $subject ), vsprintf( $text, array( $main, $site_name, ...$others ) ) );
		} finally {
			if ( $has_locale ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Address where the person chooses a password. WordPress makes and checks
	 * its key.
	 *
	 * @param WP_User $user Who.
	 * @return string Empty when WordPress or another plugin refuses.
	 */
	private static function create_password_link( WP_User $user ): string {
		$key = get_password_reset_key( $user );
		return is_wp_error( $key ) ? '' : network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
	}
}
