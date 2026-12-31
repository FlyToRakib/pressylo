<?php
/**
 * Addresses for AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Modules\Seo\TextAnswer;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Rest\ActionRoutes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An app only gets the address of the server. All others it finds from there.
 */
final class AiAppAddresses {

	public const REST_NAMESPACE = 'pressylo';
	public const ROUTE          = 'mcp';
	public const BASE           = '/ai-apps';
	public const SCOPE          = 'newsroom';

	/**
	 * The address that people enter in their app.
	 */
	public static function get_server_url(): string {
		return rest_url( self::REST_NAMESPACE . '/' . self::ROUTE );
	}

	/**
	 * One of the addresses for signing in.
	 *
	 * @param string $path Such as "/token". Empty for the name of our sign-in service.
	 */
	public static function get_url( string $path = '' ): string {
		return rest_url( ActionRoutes::REST_NAMESPACE . self::BASE . $path );
	}

	/**
	 * Tells an app where people sign in.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe_server(): array {
		return array(
			'resource'                 => self::get_server_url(),
			'resource_name'            => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . ' (Pressylo)',
			'authorization_servers'    => array( self::get_url() ),
			'scopes_supported'         => array( self::SCOPE ),
			'bearer_methods_supported' => array( 'header' ),
		);
	}

	/**
	 * Tells an app how people sign in. Some apps read this only in the form of
	 * OpenID, which wants to know keys that we do not use.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe_sign_in(): array {
		return array(
			'issuer'                                => self::get_url(),
			'authorization_endpoint'                => self::get_url( '/authorize' ),
			'token_endpoint'                        => self::get_url( '/token' ),
			'registration_endpoint'                 => self::get_url( '/register' ),
			'jwks_uri'                              => self::get_url( '/keys' ),
			'scopes_supported'                      => array( self::SCOPE ),
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'query' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'token_endpoint_auth_methods_supported' => array( 'none' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'subject_types_supported'               => array( 'public' ),
			'id_token_signing_alg_values_supported' => array( 'RS256' ),
			'client_id_metadata_document_supported' => true,
			'authorization_response_iss_parameter_supported' => true,
		);
	}

	/**
	 * Answers the addresses at the root of the website, where apps look too.
	 * On websites in a folder WordPress never sees them, and nobody needs them.
	 */
	public static function answer_root(): void {
		$path = NewsroomAddress::read_path();
		$data = match ( 1 ) {
			preg_match( '~^\.well-known/oauth-protected-resource(/|$)~', $path ) => self::describe_server(),
			preg_match( '~^\.well-known/(oauth-authorization-server|openid-configuration)/.*' . preg_quote( ActionRoutes::REST_NAMESPACE . self::BASE, '~' ) . '$~', $path ), preg_match( '~^\.well-known/oauth-authorization-server$~', $path ) => self::describe_sign_in(),
			default => null,
		};
		if ( null !== $data ) {
			header( 'Access-Control-Allow-Origin: *' );
			TextAnswer::send( 'application/json', (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES ), HOUR_IN_SECONDS );
		}
	}
}
