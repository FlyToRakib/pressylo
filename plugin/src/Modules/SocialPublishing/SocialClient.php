<?php
/**
 * Asks the servers of the networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns every answer into the same few kinds of problems.
 */
final class SocialClient {

	private const SHORT_WAIT   = 120;
	private const MOST_WAIT    = 6 * HOUR_IN_SECONDS;
	private const MOST_SECONDS = 25;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Sends requests.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * One request.
	 *
	 * @param string                $service  Name of the network.
	 * @param string                $method   GET, POST, PUT or DELETE.
	 * @param string                $url      Full address.
	 * @param array<string, string> $headers  Headers by name.
	 * @param mixed                 $body     Text, or values that are sent as JSON. Null for nothing.
	 * @param bool                  $is_post  Whether it creates a post. Then nobody knows what happened without an answer.
	 * @return array{status: int, headers: array<string, string>, body: array<string, mixed>}
	 * @throws SocialException When there was no usable answer.
	 */
	public function ask( string $service, string $method, string $url, array $headers = array(), mixed $body = null, bool $is_post = false ): array {
		if ( is_array( $body ) ) {
			$headers['Content-Type'] = 'application/json';
			$body                    = (string) wp_json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		try {
			$answer = $this->client->request( $service, $method, $url, $headers, (string) $body, self::MOST_SECONDS );
		} catch ( OutsideRequestException $error ) {
			throw $is_post ? SocialException::unknown() : new SocialException( esc_html( $error->getMessage() ), self::SHORT_WAIT ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		if ( $answer['status'] >= 500 ) {
			throw $is_post ? SocialException::unknown() : new SocialException( esc_html__( 'The network has a problem at the moment.', 'pressylo' ), self::SHORT_WAIT ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		$values = json_decode( $answer['body'], true );
		$values = is_array( $values ) ? $values : array();
		if ( 429 === $answer['status'] ) {
			$wait = (int) ( $answer['headers']['retry-after'] ?? $values['parameters']['retry_after'] ?? $values['retry_after'] ?? 15 * MINUTE_IN_SECONDS );
			throw new SocialException( esc_html__( 'The network allows no more posts at the moment.', 'pressylo' ), min( self::MOST_WAIT, max( self::SHORT_WAIT, $wait ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only a number.
		}
		return array(
			'status'  => $answer['status'],
			'headers' => $answer['headers'],
			'body'    => $values,
		);
	}
}
