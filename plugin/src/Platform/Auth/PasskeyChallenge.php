<?php
/**
 * Asks a browser for a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Crypto\Base64Url;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The challenge is a token of ours: 256 random bits that work once, for five
 * minutes, and for making or using a passkey only.
 */
final class PasskeyChallenge {

	/**
	 * What is needed.
	 *
	 * @param AccessTokenRepository $tokens   Challenges.
	 * @param PasskeyRepository     $passkeys Passkeys of all users.
	 */
	public function __construct(
		private readonly AccessTokenRepository $tokens,
		private readonly PasskeyRepository $passkeys,
	) {
	}

	/**
	 * What the browser needs to make a passkey.
	 *
	 * @param WP_User $user Who.
	 * @return array<string, mixed> PublicKeyCredentialCreationOptions, bytes as text.
	 */
	public function create_for_registration( WP_User $user ): array {
		return array(
			'challenge'              => $this->tokens->create( TokenPurpose::PasskeyChallenge, 'user', $user->ID ),
			'rp'                     => array(
				'id'   => self::get_domain(),
				'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			),
			'user'                   => array(
				// No personal data: the device may show it to others.
				'id'          => Base64Url::encode( hash_hmac( 'sha256', (string) $user->ID, wp_salt(), true ) ),
				'name'        => $user->user_login,
				'displayName' => $user->display_name,
			),
			'pubKeyCredParams'       => array_map(
				static fn( int $algorithm ): array => array(
					'type' => 'public-key',
					'alg'  => $algorithm,
				),
				array( CosePublicKey::ES256, CosePublicKey::EDDSA, CosePublicKey::RS256 )
			),
			'excludeCredentials'     => array_map(
				static fn( array $passkey ): array => array(
					'type' => 'public-key',
					'id'   => $passkey['credential_id'],
				),
				$this->passkeys->get_for( $user->ID )
			),
			'authenticatorSelection' => array(
				'residentKey'      => 'required',
				'userVerification' => 'required',
			),
			'attestation'            => 'none',
			'timeout'                => 120000,
		);
	}

	/**
	 * What the browser needs to use a passkey. The device shows its own list,
	 * so nobody has to type a name and nobody learns who has a passkey.
	 *
	 * @return array<string, mixed> PublicKeyCredentialRequestOptions, bytes as text.
	 */
	public function create_for_sign_in(): array {
		return array(
			'challenge'        => $this->tokens->create( TokenPurpose::PasskeyChallenge, 'visitor', 0 ),
			'rpId'             => self::get_domain(),
			'allowCredentials' => array(),
			'userVerification' => 'required',
			'timeout'          => 120000,
		);
	}

	/**
	 * Checks a new passkey and stores it.
	 *
	 * @param int                   $user_id WordPress user.
	 * @param array<string, string> $answer  "client_data_json" and "attestation_object", bytes as text.
	 * @param string                $name    Name that the person gave.
	 * @return int Its id.
	 * @throws ActionException When it is not valid.
	 */
	public function register( int $user_id, array $answer, string $name ): int {
		try {
			$client_data = self::decode( $answer['client_data_json'] );
			$credential  = self::create_verifier()->verify_registration( $client_data, self::decode( $answer['attestation_object'] ), $this->take( $client_data, 'user', $user_id ) );
			return $this->passkeys->insert( $user_id, $credential, $name ) ?? throw self::create_error();
		} catch ( PasskeyVerificationException ) {
			throw self::create_error();
		}
	}

	/**
	 * Checks a sign-in.
	 *
	 * @param array<string, string> $answer "credential_id", "client_data_json", "authenticator_data" and "signature", bytes as text.
	 * @return int WordPress user, taken from the stored passkey.
	 * @throws ActionException When it is not valid.
	 */
	public function verify_sign_in( array $answer ): int {
		try {
			$client_data = self::decode( $answer['client_data_json'] );
			// First, so a challenge is used up also by a wrong answer.
			$challenge  = $this->take( $client_data, 'visitor', 0 );
			$passkey    = $this->passkeys->find( self::decode( $answer['credential_id'] ) ) ?? throw self::create_error();
			$credential = self::create_verifier()->verify_sign_in( $passkey['credential'], $client_data, self::decode( $answer['authenticator_data'] ), self::decode( $answer['signature'] ), $challenge );
		} catch ( PasskeyVerificationException ) {
			throw self::create_error();
		}
		if ( ! $this->passkeys->save_use( $passkey['id'], $credential ) ) {
			throw self::create_error();
		}
		return $passkey['user_id'];
	}

	/**
	 * Uses the challenge that the browser says it was given.
	 *
	 * @param string $client_data  JSON of the browser.
	 * @param string $subject_type "user" or "visitor".
	 * @param int    $subject_id   WordPress user or 0.
	 * @return string The challenge (binary).
	 * @throws PasskeyVerificationException When we never gave it, or it was used.
	 */
	private function take( string $client_data, string $subject_type, int $subject_id ): string {
		$data      = json_decode( $client_data, true, 8 );
		$challenge = is_array( $data ) && is_string( $data['challenge'] ?? null ) ? $data['challenge'] : '';
		$token     = $this->tokens->take( TokenPurpose::PasskeyChallenge, $challenge );
		if ( ! $token || $subject_type !== $token['subject_type'] || $subject_id !== $token['subject_id'] ) {
			throw new PasskeyVerificationException( 'The challenge is not one of ours.' );
		}
		return self::decode( $challenge );
	}

	/**
	 * The verifier of this website.
	 */
	private static function create_verifier(): PasskeyVerifier {
		return new PasskeyVerifier( self::get_domain(), array( SignInOrigin::get() ) );
	}

	/**
	 * Domain without port.
	 */
	private static function get_domain(): string {
		return (string) wp_parse_url( home_url(), PHP_URL_HOST );
	}

	/**
	 * Text to bytes.
	 *
	 * @param string $text Base64url.
	 * @throws PasskeyVerificationException When it is no such text.
	 */
	private static function decode( string $text ): string {
		return Base64Url::decode( $text ) ?? throw new PasskeyVerificationException( 'This is not base64url.' );
	}

	/**
	 * One message for everything, so nobody learns what was wrong.
	 */
	private static function create_error(): ActionException {
		return new ActionException( 'passkey_not_accepted', __( 'This passkey was not accepted. Please try again.', 'pressylo' ), 400 );
	}
}
