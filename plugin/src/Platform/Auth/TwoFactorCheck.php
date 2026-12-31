<?php
/**
 * Checks the second step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Accounts\AccountMailer;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Limits\RateLimiter;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Used when somebody signs in, and when somebody confirms who they are.
 */
final class TwoFactorCheck {

	private const MOST_TRIES  = 5;
	private const TRY_SECONDS = 15 * MINUTE_IN_SECONDS;
	private const MOST_CODES  = 4;

	/**
	 * Zero of the digits that people type: Arabic, Persian, Hindi, Bangla.
	 */
	private const ZEROS = array( 0x0660, 0x06F0, 0x0966, 0x09E6 );

	/**
	 * What is needed.
	 *
	 * @param TwoFactorMethodRepository $methods  Second steps of all users.
	 * @param PasskeyRepository         $passkeys Passkeys of all users.
	 * @param SecuritySettings          $settings Who needs a second step.
	 * @param AccessTokenRepository     $tokens   Codes that were sent.
	 * @param RateLimiter               $limiter  Stops guessing.
	 * @param AccountMailer             $mailer   Sends codes by email.
	 */
	public function __construct(
		private readonly TwoFactorMethodRepository $methods,
		private readonly PasskeyRepository $passkeys,
		private readonly SecuritySettings $settings,
		private readonly AccessTokenRepository $tokens,
		private readonly RateLimiter $limiter,
		private readonly AccountMailer $mailer,
	) {
	}

	/**
	 * Second steps this person can use. A passkey alone counts only for those
	 * who must have a second step: others may add one just for comfort.
	 *
	 * @param WP_User $user A user.
	 * @return list<string> Empty when a password is enough, or nothing is set up yet.
	 */
	public function get_methods( WP_User $user ): array {
		$types  = array_keys( $this->methods->count_by_type( $user->ID ) );
		$is_set = array() !== array_diff( $types, array( TwoFactorMethodType::RecoveryCode->value ) );
		if ( ( $is_set || $this->settings->needs_second_step( $user ) ) && $this->passkeys->count_for( $user->ID ) > 0 ) {
			return array( ...$types, 'passkey' );
		}
		return $is_set ? $types : array();
	}

	/**
	 * Checks a code.
	 *
	 * @param WP_User             $user Who.
	 * @param TwoFactorMethodType $type Kind of code.
	 * @param string              $code What was typed.
	 * @throws ActionException When it is wrong, or there were too many.
	 */
	public function check( WP_User $user, TwoFactorMethodType $type, string $code ): void {
		$this->count_try( $user->ID );
		$is_right = match ( $type ) {
			TwoFactorMethodType::AuthenticatorApp => $this->methods->take_app_code( $user->ID, self::read_digits( $code ) ),
			TwoFactorMethodType::EmailCode        => isset( $this->methods->count_by_type( $user->ID )[ $type->value ] ) && $this->take_sent_code( $user->ID, $code ),
			TwoFactorMethodType::RecoveryCode     => $this->methods->take_recovery_code( $user->ID, $code ),
		};
		if ( ! $is_right ) {
			throw ActionException::wrong_code();
		}
		$this->forget_tries( $user->ID );
	}

	/**
	 * Sends a code by email.
	 *
	 * @param WP_User $user Who.
	 * @throws ActionException When there were too many, or there is no address.
	 */
	public function send_code( WP_User $user ): void {
		$wait_seconds = $this->limiter->count( "email_code:{$user->ID}", self::MOST_CODES, self::TRY_SECONDS );
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
		if ( '' === $user->user_email ) {
			throw new ActionException( 'no_email', esc_html__( 'This account has no email address.', 'pressylo' ), 409 );
		}
		$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$this->tokens->delete( TokenPurpose::EmailCode, 'user', $user->ID );
		$this->tokens->create( TokenPurpose::EmailCode, 'user', $user->ID, token: "{$user->ID}|{$code}" );
		if ( ! $this->mailer->send_code( $user, $code ) ) {
			throw new ActionException( 'email_not_sent', esc_html__( 'The email could not be sent. Please use another way.', 'pressylo' ), 503 );
		}
	}

	/**
	 * Uses a code that was sent.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $code    What was typed.
	 */
	public function take_sent_code( int $user_id, string $code ): bool {
		return null !== $this->tokens->take( TokenPurpose::EmailCode, $user_id . '|' . self::read_digits( $code ) );
	}

	/**
	 * Counts a try before it is checked, so many at once do not help.
	 *
	 * @param int $user_id WordPress user.
	 * @throws ActionException When there were too many.
	 */
	public function count_try( int $user_id ): void {
		$wait_seconds = $this->limiter->count( "second_step:{$user_id}", self::MOST_TRIES, self::TRY_SECONDS );
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
	}

	/**
	 * After a right code.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function forget_tries( int $user_id ): void {
		$this->limiter->reset( "second_step:{$user_id}", self::TRY_SECONDS );
	}

	/**
	 * Digits of a code, in any of these scripts.
	 *
	 * @param string $code As typed.
	 */
	public static function read_digits( string $code ): string {
		$digits = array();
		foreach ( self::ZEROS as $zero ) {
			for ( $digit = 0; $digit < 10; $digit++ ) {
				$digits[ html_entity_decode( '&#' . ( $zero + $digit ) . ';', ENT_QUOTES, 'UTF-8' ) ] = (string) $digit;
			}
		}
		return (string) preg_replace( '/[^0-9]/', '', strtr( $code, $digits ) );
	}
}
