<?php
/**
 * Makes guessing passwords useless.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Limits\RateLimiter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every try is counted before the password is checked, so a thousand at once
 * do not help. The wait grows: one minute, fifteen minutes, one hour.
 */
final class SignInLimiter {

	private const LIMITS_FROM_ONE_ADDRESS = array(
		MINUTE_IN_SECONDS      => 5,
		15 * MINUTE_IN_SECONDS => 10,
		HOUR_IN_SECONDS        => 20,
	);

	/**
	 * From everywhere together. High, because otherwise a stranger could keep
	 * an editor out by typing wrong passwords.
	 */
	private const LIMIT_FROM_EVERYWHERE = 100;

	/**
	 * Wrong tries of one address for all accounts together. A whole
	 * newsroom often has one address, so right passwords do not count.
	 */
	private const LIMIT_OF_AN_ADDRESS   = 300;
	private const SECONDS_OF_AN_ADDRESS = 15 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param RateLimiter $limiter Counts.
	 */
	public function __construct( private readonly RateLimiter $limiter ) {
	}

	/**
	 * Counts a try.
	 *
	 * @param string $account    Which account, or what was typed when there is none.
	 * @param string $ip_address Address of the visitor.
	 * @return int Seconds to wait, 0 when it is allowed.
	 */
	public function count( string $account, string $ip_address ): int {
		$wait_seconds = $this->limiter->count( "sign_in_address:{$ip_address}", self::LIMIT_OF_AN_ADDRESS, self::SECONDS_OF_AN_ADDRESS );
		foreach ( self::LIMITS_FROM_ONE_ADDRESS as $seconds => $limit ) {
			$wait_seconds = max( $wait_seconds, $this->limiter->count( "sign_in:{$account}:{$ip_address}", $limit, $seconds ) );
		}
		return max( $wait_seconds, $this->limiter->count( "sign_in:{$account}", self::LIMIT_FROM_EVERYWHERE, HOUR_IN_SECONDS ) );
	}

	/**
	 * Counts what was typed. Only this decides what a stranger is told: a name
	 * and an email address that are locked together would show that they belong
	 * to one account.
	 *
	 * @param string $typed      What was typed.
	 * @param string $ip_address Address of the visitor.
	 * @return int Seconds to wait, 0 when it is allowed.
	 */
	public function count_typed( string $typed, string $ip_address ): int {
		$wait_seconds = 0;
		foreach ( self::LIMITS_FROM_ONE_ADDRESS as $seconds => $limit ) {
			$wait_seconds = max( $wait_seconds, $this->limiter->count( "sign_in_typed:{$typed}:{$ip_address}", $limit, $seconds ) );
		}
		return $wait_seconds;
	}

	/**
	 * Whether the owner of the account should hear about it: once in an hour.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function is_first_lock( int $user_id ): bool {
		return 0 === $this->limiter->count( "sign_in_lock:{$user_id}", 1, HOUR_IN_SECONDS );
	}

	/**
	 * After the right password from this address.
	 *
	 * @param string $account    As above.
	 * @param string $ip_address Address of the visitor.
	 * @param string $typed      What was typed.
	 */
	public function forget( string $account, string $ip_address, string $typed = '' ): void {
		$this->limiter->take_back( "sign_in_address:{$ip_address}", self::SECONDS_OF_AN_ADDRESS );
		$this->limiter->take_back( "sign_in:{$account}", HOUR_IN_SECONDS );
		foreach ( array_keys( self::LIMITS_FROM_ONE_ADDRESS ) as $seconds ) {
			$this->limiter->reset( "sign_in:{$account}:{$ip_address}", $seconds );
			$this->limiter->reset( "sign_in_typed:{$typed}:{$ip_address}", $seconds );
		}
	}
}
