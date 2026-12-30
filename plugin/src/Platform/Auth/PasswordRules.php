<?php
/**
 * Which passwords are good enough.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Actions\ActionException;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Length matters most (NIST SP 800-63B). No rules about signs and capitals:
 * they make people write passwords down.
 */
final class PasswordRules {

	private const MOST_LENGTH = 4096;

	/**
	 * Beginnings and wholes that everybody tries first.
	 */
	private const COMMON = array( 'password', 'passw0rd', 'qwerty', 'asdfgh', 'zxcvbn', 'letmein', 'welcome', 'iloveyou', 'administrator', 'newspaper', 'newsroom', 'editor', 'reporter', 'abcdef', 'abc123', '1q2w3e', '123456', '654321', '987654', '012345', 'bangladesh', 'pressylo' );

	/**
	 * What is needed.
	 *
	 * @param SecuritySettings $settings Fewest characters.
	 */
	public function __construct( private readonly SecuritySettings $settings ) {
	}

	/**
	 * Refuses a weak password.
	 *
	 * @param string  $password The new password.
	 * @param WP_User $user     Whose it is.
	 * @throws ActionException When it is too weak.
	 */
	public function check( string $password, WP_User $user ): void {
		$problem = $this->find_problem( $password, $user );
		if ( '' !== $problem ) {
			throw ActionException::invalid_input( array( 'password' => esc_html( $problem ) ) );
		}
	}

	/**
	 * What is wrong with a password.
	 *
	 * @param string  $password The new password.
	 * @param WP_User $user     Whose it is.
	 * @return string Empty when it is good.
	 */
	public function find_problem( string $password, WP_User $user ): string {
		$least = $this->settings->get_password_length();
		if ( mb_strlen( $password ) < $least ) {
			/* translators: %d: number of characters. */
			return sprintf( _n( 'Use at least %d character.', 'Use at least %d characters.', $least, 'pressylo' ), $least );
		}
		if ( strlen( $password ) > self::MOST_LENGTH ) {
			return __( 'This password is too long.', 'pressylo' );
		}
		$plain = mb_strtolower( $password );
		$rest  = $plain;
		foreach ( array( ...self::COMMON, ...$this->get_own_words( $user ) ) as $word ) {
			$rest = str_replace( $word, '', $rest );
		}
		// A known word is fine as a part of something longer.
		if ( mb_strlen( $rest ) < $least / 2 || count( array_unique( mb_str_split( $plain ) ) ) < 5 ) {
			return __( 'This password is easy to guess. Use several words that do not belong together.', 'pressylo' );
		}
		return '';
	}

	/**
	 * Words that others know about the person.
	 *
	 * @param WP_User $user Whose password.
	 * @return string[]
	 */
	private function get_own_words( WP_User $user ): array {
		$words = preg_split( '/[\s@.]+/u', mb_strtolower( "{$user->user_login} {$user->user_email} {$user->display_name}" ) );
		return array_filter( false === $words ? array() : $words, static fn( string $word ): bool => mb_strlen( $word ) >= 3 );
	}
}
