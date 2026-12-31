<?php
/**
 * The only way out to other servers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

use Exception;
use Pressylo\Core\Installation;
use WP_Error;
use WpOrg\Requests\Hooks;
use WpOrg\Requests\Requests;
use WpOrg\Requests\Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing leaves the site unless the publication has switched it on. HTTPS only,
 * public addresses only, limited time and size. Only for a server that the
 * owner has entered, the own network is allowed.
 */
final class HttpClient {

	private const MOST_REDIRECTS = 3;
	private const MOST_SECONDS   = 10;
	private const MOST_BYTES     = 5 * MB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param ServicePause $breaker      Pauses services that are down.
	 * @param Installation $installation Knows whether this is a copy of the site.
	 */
	public function __construct(
		private readonly ServicePause $breaker,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Sends a request.
	 *
	 * @param string                $service      Short name for the pause, e.g. "web_push".
	 * @param string                $method       GET, POST, PUT or DELETE.
	 * @param string                $url          Full address.
	 * @param array<string, string> $headers      Headers by name.
	 * @param string                $body         Data to send.
	 * @param int                   $most_seconds Longest time to wait.
	 * @param bool                  $allows_own_network Also http, any port and private addresses. Only for an address that the owner has entered, never for one from outside.
	 * @param int                   $most_bytes   Longest answer that is read.
	 * @return array{status: int, headers: array<string, string>, body: string} Also for refusals such as 404.
	 * @throws OutsideRequestException When there was no answer.
	 */
	public function request( string $service, string $method, string $url, array $headers = array(), string $body = '', int $most_seconds = self::MOST_SECONDS, bool $allows_own_network = false, int $most_bytes = self::MOST_BYTES ): array {
		$this->check_service( $service );
		for ( $redirects = 0; ; $redirects++ ) {
			$answer   = $this->send( $service, $method, $url, $headers, $body, $most_seconds, $allows_own_network, $most_bytes );
			$location = $answer['headers']['location'] ?? '';
			if ( $answer['status'] < 300 || $answer['status'] >= 400 || '' === $location ) {
				return $answer;
			}
			if ( $allows_own_network || $redirects >= self::MOST_REDIRECTS ) {
				throw new OutsideRequestException( esc_html__( 'The service sends us from one address to the next.', 'pressylo' ) );
			}
			$next_url = \WP_Http::make_absolute_url( $location, $url );
			if ( wp_parse_url( $next_url, PHP_URL_HOST ) !== wp_parse_url( $url, PHP_URL_HOST ) ) {
				// Passwords and data are only for the server they were meant for.
				$headers = array();
				$body    = '';
				$method  = 'GET';
			} elseif ( $answer['status'] <= 303 ) {
				$body   = '';
				$method = 'GET';
			}
			$url = $next_url;
		}
	}

	/**
	 * Sends several requests at the same time. Redirects are not followed.
	 *
	 * @param string                                                                                       $service      Short name for the pause.
	 * @param array<int, array{method: string, url: string, headers: array<string, string>, body: string}> $requests     Only addresses on the internet.
	 * @param int                                                                                          $most_seconds Longest time to wait.
	 * @return array<int, array{status: int, headers: array<string, string>, body: string}|OutsideRequestException> With the same keys.
	 */
	public function request_many( string $service, array $requests, int $most_seconds = self::MOST_SECONDS ): array {
		$results = array();
		$ready   = array();
		// Another plugin may answer requests itself. WordPress asks it for single ones only.
		$is_single = count( $requests ) < 2 || has_filter( 'pre_http_request' );
		$known     = array();
		foreach ( $requests as $key => $request ) {
			try {
				if ( $is_single ) {
					$results[ $key ] = $this->request( $service, $request['method'], $request['url'], $request['headers'], $request['body'], $most_seconds );
					continue;
				}
				$this->check_service( $service );
				$host             = $this->get_checked_host( $request['url'] );
				$known[ $host ] ??= $this->find_address( $host, false );
				$ready[ $key ]    = array(
					'url'     => $request['url'],
					'type'    => $request['method'],
					'headers' => $request['headers'],
					'data'    => $request['body'],
					'options' => array( 'hooks' => self::hold_address( $host, $known[ $host ] ) ),
				);
			} catch ( OutsideRequestException $error ) {
				$results[ $key ] = $error;
			}
		}
		if ( ! $ready ) {
			return $results;
		}
		$options    = array(
			'timeout'          => (float) $most_seconds,
			'useragent'        => 'Pressylo/' . PRESSYLO_VERSION,
			'verify'           => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
			'follow_redirects' => false,
			'max_bytes'        => self::MOST_BYTES,
		);
		$has_answer = false;
		foreach ( Requests::request_multiple( $ready, $options ) as $key => $answer ) {
			$is_answer       = $answer instanceof Response && is_int( $answer->status_code );
			$has_answer      = $has_answer || ( $is_answer && $answer->status_code < 500 );
			$results[ $key ] = $is_answer ? array(
				'status'  => $answer->status_code,
				'headers' => array_map( static fn( mixed $value ): string => is_array( $value ) ? implode( ', ', $value ) : (string) $value, $answer->headers->getAll() ),
				'body'    => $answer->body,
			) : self::explain( $answer instanceof Exception ? $answer->getMessage() : '' );
		}
		if ( $has_answer ) {
			$this->breaker->report_success( $service );
		} else {
			$this->breaker->report_failure( $service, (string) array_key_first( $known ) );
		}
		return $results;
	}

	/**
	 * Whether requests may go to a service now.
	 *
	 * @param string $service Short name for the pause.
	 * @throws OutsideRequestException When not.
	 */
	private function check_service( string $service ): void {
		if ( ! $this->installation->is_original_site() ) {
			throw new OutsideRequestException( esc_html__( 'This is a copy of the site, so nothing is sent to other services.', 'pressylo' ) );
		}
		if ( $this->breaker->get_pause( $service ) > 0 ) {
			throw new OutsideRequestException( esc_html__( 'This service does not answer at the moment. It is tried again later.', 'pressylo' ) );
		}
	}

	/**
	 * Why there is no answer.
	 *
	 * @param string $reason Words of cURL.
	 */
	private static function explain( string $reason ): OutsideRequestException {
		// 6, 7, 35 and 60: there was no connection at all.
		return new OutsideRequestException( esc_html__( 'The service could not be reached.', 'pressylo' ), 1 !== preg_match( '/cURL error (6|7|35|60)\b/', $reason ) );
	}

	/**
	 * Lets the connection go to the address that was checked, as in send().
	 *
	 * @param string $host    Name of the server.
	 * @param string $address Its address.
	 */
	private static function hold_address( string $host, string $address ): Hooks {
		$hooks = new Hooks();
		$hooks->register(
			'curl.before_multi_add',
			static function ( mixed &$connection ) use ( $host, $address ): void {
				// phpcs:disable WordPress.WP.AlternativeFunctions -- There is no other way to set the address.
				curl_setopt( $connection, CURLOPT_RESOLVE, array( "{$host}:443:" . ( str_contains( $address, ':' ) ? "[{$address}]" : $address ) ) );
				curl_setopt( $connection, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS );
				// phpcs:enable
			}
		);
		return $hooks;
	}

	/**
	 * Sends one request without following redirects.
	 *
	 * @param string                $service      Short name for the pause.
	 * @param string                $method       GET, POST, PUT or DELETE.
	 * @param string                $url          Full address.
	 * @param array<string, string> $headers      Headers by name.
	 * @param string                $body         Data to send.
	 * @param int                   $most_seconds Longest time to wait.
	 * @param bool                  $allows_own_network Also http, any port and private addresses. Only for an address that the owner has entered, never for one from outside.
	 * @param int                   $most_bytes   Longest answer that is read.
	 * @return array{status: int, headers: array<string, string>, body: string}
	 * @throws OutsideRequestException When there was no answer.
	 */
	private function send( string $service, string $method, string $url, array $headers, string $body, int $most_seconds, bool $allows_own_network, int $most_bytes ): array {
		$host    = $allows_own_network ? $this->get_own_host( $url ) : $this->get_checked_host( $url );
		$address = $this->find_address( $host, $allows_own_network );
		$parts   = wp_parse_url( $url );
		$is_safe = 'https' === strtolower( $parts['scheme'] ?? '' );
		$port    = $parts['port'] ?? ( $is_safe ? 443 : 80 );
		// The connection goes to the address that was checked. Else the name could point somewhere else a moment later.
		$pin_address = static function ( mixed $connection ) use ( $host, $address, $port, $is_safe ): void {
			// phpcs:disable WordPress.WP.AlternativeFunctions -- WordPress offers its cURL handle in this action. There is no other way to set the address.
			curl_setopt( $connection, CURLOPT_RESOLVE, array( "{$host}:{$port}:" . ( str_contains( $address, ':' ) ? "[{$address}]" : $address ) ) );
			curl_setopt( $connection, CURLOPT_PROTOCOLS, $is_safe ? CURLPROTO_HTTPS : CURLPROTO_HTTP );
			// phpcs:enable
		};
		add_action( 'http_api_curl', $pin_address, 99 );
		try {
			$response = wp_remote_request(
				$url,
				array(
					'method'              => $method,
					'headers'             => $headers,
					'body'                => $body,
					'timeout'             => (float) $most_seconds,
					'redirection'         => 0,
					'sslverify'           => true,
					'limit_response_size' => $most_bytes,
					'user-agent'          => 'Pressylo/' . PRESSYLO_VERSION,
				)
			);
		} finally {
			remove_action( 'http_api_curl', $pin_address, 99 );
		}
		if ( $response instanceof WP_Error ) {
			$this->breaker->report_failure( $service, $host );
			throw self::explain( $response->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( $status >= 500 ) {
			$this->breaker->report_failure( $service, $host );
		} else {
			$this->breaker->report_success( $service );
		}
		$answer_headers = array();
		foreach ( wp_remote_retrieve_headers( $response ) as $name => $value ) {
			$answer_headers[ strtolower( (string) $name ) ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}
		return array(
			'status'  => $status,
			'headers' => $answer_headers,
			'body'    => wp_remote_retrieve_body( $response ),
		);
	}

	/**
	 * Host of an address that is allowed.
	 *
	 * @param string $url Full address.
	 * @throws OutsideRequestException When it is not a normal HTTPS address.
	 */
	private function get_checked_host( string $url ): string {
		$parts = wp_parse_url( $url );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		// A dot at the end is refused, too: cURL would not find the held address for it.
		if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || 443 !== ( $parts['port'] ?? 443 ) || isset( $parts['user'] ) || 1 !== preg_match( '/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/D', $host ) ) {
			throw new OutsideRequestException( esc_html__( 'Only addresses that begin with https:// and have a name are allowed.', 'pressylo' ) );
		}
		$this->check_curl();
		return $host;
	}

	/**
	 * Host of a server in the own network.
	 *
	 * @param string $url Full address.
	 * @throws OutsideRequestException When it is no web address.
	 */
	private function get_own_host( string $url ): string {
		$parts = wp_parse_url( $url );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		if ( ! is_array( $parts ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) || isset( $parts['user'] ) || 1 !== preg_match( '/^[a-z0-9]([a-z0-9._-]{0,251}[a-z0-9])?$/D', $host ) ) {
			throw new OutsideRequestException( esc_html__( 'This is not the address of a server.', 'pressylo' ) );
		}
		$this->check_curl();
		return $host;
	}

	/**
	 * Without cURL the address cannot be held.
	 *
	 * @throws OutsideRequestException When it is missing.
	 */
	private function check_curl(): void {
		if ( ! function_exists( 'curl_setopt' ) ) {
			throw new OutsideRequestException( esc_html__( 'The PHP extension "curl" is needed. Ask your hosting company to switch it on.', 'pressylo' ) );
		}
	}

	/**
	 * Address of a host. When one of its addresses is forbidden, none is used.
	 *
	 * @param string $host               Name of the server.
	 * @param bool   $allows_own_network Whether it can be in the own network.
	 * @throws OutsideRequestException When it has none or a forbidden one.
	 */
	private function find_address( string $host, bool $allows_own_network ): string {
		$addresses = gethostbynamel( $host );
		if ( ! $addresses ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Gives a warning when the name server does not answer.
			$addresses = array_column( (array) @dns_get_record( $host, DNS_AAAA ), 'ipv6' );
		}
		if ( ! $addresses ) {
			throw new OutsideRequestException( esc_html__( 'There is no server with this name.', 'pressylo' ) );
		}
		foreach ( $addresses as $address ) {
			if ( ! ( $allows_own_network ? AddressGuard::is_reachable( $address ) : AddressGuard::is_public( $address ) ) ) {
				throw new OutsideRequestException( esc_html__( 'This address belongs to a private network and is not allowed.', 'pressylo' ) );
			}
		}
		return $addresses[0];
	}
}
