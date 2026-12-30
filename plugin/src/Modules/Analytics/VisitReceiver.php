<?php
/**
 * Takes the message of a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers before theme and other plugins do their work, so thousands of
 * messages do no harm. It trusts nothing: what cannot be true is left out here
 * and when the numbers are added up.
 */
final class VisitReceiver {

	private const MOST_BYTES = 4096;
	private const MOST_ADS   = 25;

	/**
	 * Programs that look at pages. They mostly do not run scripts anyway.
	 */
	private const ROBOTS = '/bot|crawl|spider|slurp|headless|lighthouse|preview|monitor|curl|wget|python|java\\/|facebookexternalhit/i';

	/**
	 * What is needed.
	 *
	 * @param MetricEventRepository $events Keeps messages for a minute.
	 */
	public function __construct( private readonly MetricEventRepository $events ) {
	}

	/**
	 * Whether this request is such a message.
	 */
	public static function is_message(): bool {
		return isset( $_GET[ VisitCounting::PARAMETER ], $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Readers are not signed in, and pages in a cache can hold no nonce. A message changes only numbers.
	}

	/**
	 * Keeps the message and ends the request.
	 *
	 * @return never
	 */
	public function answer(): never {
		$text    = (string) file_get_contents( 'php://input', false, null, 0, self::MOST_BYTES + 1 );
		$browser = isset( $_SERVER['HTTP_USER_AGENT'] ) && is_string( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$address = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$message = strlen( $text ) > self::MOST_BYTES ? null : self::read( json_decode( $text, true, 5 ) );
		$is_ours = ! preg_grep( '/^wordpress_logged_in_/', array_map( strval( ... ), array_keys( $_COOKIE ) ) );
		if ( $message && $is_ours && '' !== $browser && 1 !== preg_match( self::ROBOTS, $browser ) ) {
			$this->events->add( VisitCounting::mark_visitor( $address, $browser ), $message );
		}
		// Always the same answer, so nobody learns what was counted.
		status_header( 204 );
		header( 'Cache-Control: no-store' );
		exit;
	}

	/**
	 * Keeps only what a message may hold.
	 *
	 * @param mixed $message What was sent.
	 * @return array{ads: list<array{id: int, slot: string, device: string, what: string}>}|null Null when it is no message.
	 */
	public static function read( mixed $message ): ?array {
		if ( ! is_array( $message ) || ! is_array( $message['ads'] ?? null ) || ! array_is_list( $message['ads'] ) || count( $message['ads'] ) > self::MOST_ADS * 3 ) {
			return null;
		}
		$ads = array();
		foreach ( $message['ads'] as $ad ) {
			if ( ! is_array( $ad ) || ! is_int( $ad['id'] ?? null ) || $ad['id'] < 1 || ! in_array( $ad['what'] ?? '', array( 'loaded', 'viewable', 'click' ), true ) || ! in_array( $ad['device'] ?? '', array( 'phone', 'tablet', 'desktop' ), true ) || ! is_string( $ad['slot'] ?? null ) || 1 !== preg_match( '/^[a-z0-9_]{1,60}$/D', $ad['slot'] ) ) {
				return null;
			}
			$ads[] = array(
				'id'     => $ad['id'],
				'slot'   => $ad['slot'],
				'device' => $ad['device'],
				'what'   => $ad['what'],
			);
		}
		return $ads ? array( 'ads' => $ads ) : null;
	}
}
