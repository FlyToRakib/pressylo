<?php
/**
 * Apps that wait for a yes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Actions\ActionException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an app wants is kept for some minutes while the person signs in. It is
 * checked only then, so a stranger cannot make us ask other servers.
 */
final class AiAppRequests {

	private const SECONDS = 15 * MINUTE_IN_SECONDS;
	private const FIELDS  = array(
		'response_type'         => 20,
		'client_id'             => 6000,
		'redirect_uri'          => 1000,
		'state'                 => 2000,
		'code_challenge'        => 128,
		'code_challenge_method' => 10,
		'resource'              => 500,
	);

	/**
	 * What is needed.
	 *
	 * @param AiApps $apps Knows apps.
	 */
	public function __construct( private readonly AiApps $apps ) {
	}

	/**
	 * Keeps a request.
	 *
	 * @param array<array-key, mixed> $input What the app has sent.
	 * @return string Its name in our addresses.
	 */
	public function add( array $input ): string {
		$request = array();
		foreach ( self::FIELDS as $field => $most ) {
			$value             = $input[ $field ] ?? '';
			$request[ $field ] = is_string( $value ) && strlen( $value ) <= $most ? $value : '';
		}
		$id = bin2hex( random_bytes( 16 ) );
		set_transient( "pressylo_ai_app_request_{$id}", $request, self::SECONDS );
		return $id;
	}

	/**
	 * Reads and checks a request.
	 *
	 * @param string $id From add().
	 * @return array{app: AiApp, redirect_uri: string, state: string, code_challenge: string}
	 * @throws ActionException When something is wrong. Nobody is sent to an address then.
	 */
	public function get( string $id ): array {
		$request = 1 === preg_match( '/^[0-9a-f]{32}$/D', $id ) ? get_transient( "pressylo_ai_app_request_{$id}" ) : null;
		if ( ! is_array( $request ) ) {
			throw new ActionException( 'request_is_over', esc_html__( 'This request is over. Please connect again in your app.', 'pressylo' ), 410 );
		}
		$app = $this->apps->find( $request['client_id'] );
		if ( ! $app ) {
			throw new ActionException( 'unknown_app', esc_html__( 'We do not know this app. Its description could not be read.', 'pressylo' ), 409 );
		}
		if ( ! $app->has_redirect_uri( $request['redirect_uri'] ) ) {
			throw new ActionException( 'wrong_address', esc_html__( 'The app wants to send you to an address that does not belong to it. For your safety we stop here.', 'pressylo' ), 409 );
		}
		if ( 'code' !== $request['response_type'] || 'S256' !== $request['code_challenge_method'] || 1 !== preg_match( '/^[\w-]{43}$/D', $request['code_challenge'] ) || ! in_array( untrailingslashit( $request['resource'] ), array( '', AiAppAddresses::get_server_url() ), true ) ) {
			throw new ActionException( 'app_is_too_old', esc_html__( 'This app cannot connect in a safe way. Please update it.', 'pressylo' ), 409 );
		}
		return array(
			'app'            => $app,
			'redirect_uri'   => $request['redirect_uri'],
			'state'          => $request['state'],
			'code_challenge' => $request['code_challenge'],
		);
	}

	/**
	 * Forgets a request, so it is answered only once.
	 *
	 * @param string $id From add().
	 */
	public function forget( string $id ): void {
		delete_transient( "pressylo_ai_app_request_{$id}" );
	}

	/**
	 * Address that takes the person back to the app.
	 *
	 * @param array{redirect_uri: string, state: string} $request From get().
	 * @param array<string, string>                      $answer  "code" or "error".
	 */
	public static function get_return_url( array $request, array $answer ): string {
		$answer += '' === $request['state'] ? array() : array( 'state' => $request['state'] );
		$answer += array( 'iss' => AiAppAddresses::get_url() );
		return $request['redirect_uri'] . ( str_contains( $request['redirect_uri'], '?' ) ? '&' : '?' ) . http_build_query( $answer, '', '&', PHP_QUERY_RFC3986 );
	}
}
