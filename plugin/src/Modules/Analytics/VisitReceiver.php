<?php
/**
 * Takes the message of a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Access\VisitorAddress;
use Pressylo\Platform\Limits\RateLimiter;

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
	 * A page that stays open longer is not read any more.
	 */
	private const MOST_SECONDS = 1800;
	/**
	 * Many phones share one address of their network, so these are high.
	 */
	private const MOST_FROM_A_CONNECTION        = 600;
	private const MOST_CLICKS_FROM_A_CONNECTION = 20;

	private const DEVICES = array( 'phone', 'tablet', 'desktop' );

	/**
	 * Programs that look at pages. They mostly do not run scripts anyway.
	 */
	private const ROBOTS = '/bot|crawl|spider|slurp|headless|lighthouse|preview|monitor|curl|wget|python|java\\/|facebookexternalhit/i';

	/**
	 * What is needed.
	 *
	 * @param MetricEventRepository $events  Keeps messages for a minute.
	 * @param RateLimiter           $limiter Stops floods.
	 */
	public function __construct(
		private readonly MetricEventRepository $events,
		private readonly RateLimiter $limiter,
	) {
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
		$address = VisitorAddress::read();
		$message = strlen( $text ) > self::MOST_BYTES ? null : self::read( json_decode( $text, true, 5 ) );
		$is_ours = ! preg_grep( '/^wordpress_logged_in_/', array_map( strval( ... ), array_keys( $_COOKIE ) ) );
		if ( $message && $is_ours && '' !== $browser && 1 !== preg_match( self::ROBOTS, $browser ) ) {
			$this->keep( $address, $browser, $message );
		}
		// Always the same answer, so nobody learns what was counted.
		status_header( 204 );
		header( 'Cache-Control: no-store' );
		exit;
	}

	/**
	 * Keeps a message, unless one connection sends more than its people can read.
	 *
	 * @param string                                                                                                    $address Internet address.
	 * @param string                                                                                                    $browser Name of the browser.
	 * @param array{ads: list<array{id: int, slot: string, device: string, what: string}>, view?: array<string, mixed>} $message From read().
	 */
	public function keep( string $address, string $browser, array $message ): void {
		$connection = RateLimiter::get_connection( $address );
		if ( $this->limiter->count( "visits:{$connection}", self::MOST_FROM_A_CONNECTION, MINUTE_IN_SECONDS ) > 0 ) {
			return;
		}
		$message['ads'] = array_values( array_filter( $message['ads'], fn( array $ad ): bool => 'click' !== $ad['what'] || 0 === $this->limiter->count( "ad_clicks:{$connection}:{$ad['id']}", self::MOST_CLICKS_FROM_A_CONNECTION, DAY_IN_SECONDS ) ) );
		if ( $message['ads'] || isset( $message['view'] ) ) {
			$this->events->add( VisitCounting::mark_visitor( $address, $browser ), $message );
		}
	}

	/**
	 * Keeps only what a message may hold.
	 *
	 * @param mixed $message What was sent.
	 * @return array{ads: list<array{id: int, slot: string, device: string, what: string}>, view?: array<string, mixed>}|null Null when it is no message.
	 */
	public static function read( mixed $message ): ?array {
		if ( ! is_array( $message ) || ! is_array( $message['ads'] ?? null ) || ! array_is_list( $message['ads'] ) || count( $message['ads'] ) > self::MOST_ADS * 3 ) {
			return null;
		}
		$ads = array();
		foreach ( $message['ads'] as $ad ) {
			if ( ! is_array( $ad ) || ! is_int( $ad['id'] ?? null ) || $ad['id'] < 1 || ! in_array( $ad['what'] ?? '', array( 'loaded', 'viewable', 'click' ), true ) || ! in_array( $ad['device'] ?? '', self::DEVICES, true ) || ! is_string( $ad['slot'] ?? null ) || 1 !== preg_match( '/^[a-z0-9_]{1,60}$/D', $ad['slot'] ) ) {
				return null;
			}
			$ads[] = array(
				'id'     => $ad['id'],
				'slot'   => $ad['slot'],
				'device' => $ad['device'],
				'what'   => $ad['what'],
			);
		}
		$view = is_array( $message['view'] ?? null ) ? self::read_view( $message['view'] ) : null;
		return $ads || $view ? array( 'ads' => $ads ) + ( $view ? array( 'view' => $view ) : array() ) : null;
	}

	/**
	 * Keeps only what may be known about the visit of a page.
	 *
	 * @param array<array-key, mixed> $view What was sent.
	 * @return array{article: int, first: bool, seconds: int, depth: int, device: string, is_inside: bool, host: string, medium: string, campaign: string, term: string}|null
	 */
	private static function read_view( array $view ): ?array {
		foreach ( array( 'article', 'seconds', 'depth' ) as $key ) {
			if ( ! is_int( $view[ $key ] ?? null ) || $view[ $key ] < 0 ) {
				return null;
			}
		}
		if ( ! in_array( $view['device'] ?? '', self::DEVICES, true ) ) {
			return null;
		}
		$text = static fn( string $key, int $most ): string => is_string( $view[ $key ] ?? null ) ? mb_substr( mb_strtolower( sanitize_text_field( $view[ $key ] ) ), 0, $most ) : '';
		$term = $text( 'term', 100 );
		return array(
			'article'   => $view['article'],
			'first'     => true === ( $view['first'] ?? null ),
			'seconds'   => min( self::MOST_SECONDS, $view['seconds'] ),
			'depth'     => min( 100, $view['depth'] ),
			'device'    => $view['device'],
			'is_inside' => true === ( $view['isInside'] ?? null ),
			'host'      => $text( 'host', 100 ),
			'medium'    => $text( 'medium', 20 ),
			'campaign'  => $text( 'campaign', 40 ),
			// An address or a number belongs to a person and is not kept.
			'term'      => 1 === preg_match( '/@|\d{6}/u', $term ) ? '' : $term,
		);
	}
}
