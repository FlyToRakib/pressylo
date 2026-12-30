<?php
/**
 * Checks what a browser sends when a passkey is made or used.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Crypto\Base64Url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The steps of W3C Web Authentication Level 3, sections 7.1 and 7.2, for a
 * website that does not ask which maker built the device (attestation "none").
 *
 * The caller must:
 * - make a new random challenge of at least 16 bytes for each attempt, keep
 *   it on the server for a few minutes, bind it to the person when the
 *   person is known, and delete it before checking;
 * - find the stored passkey by its id, and take the user from that record,
 *   never from the browser;
 * - refuse a new passkey whose id is already stored;
 * - save the credential returned by verify_sign_in(), so its counter is kept.
 */
final readonly class PasskeyVerifier {

	private const TYPE_REGISTRATION = 'webauthn.create';
	private const TYPE_SIGN_IN      = 'webauthn.get';

	private const MINIMUM_CHALLENGE_LENGTH = 16;
	private const MAXIMUM_INPUT_LENGTH     = 65536;
	private const MAXIMUM_ID_LENGTH        = 1023;

	private const HASH_LENGTH      = 32;
	private const HEADER_LENGTH    = 37;
	private const MODEL_ID_LENGTH  = 16;
	private const ID_LENGTH_LENGTH = 2;

	private const FLAG_USER_PRESENT   = 0x01;
	private const FLAG_USER_VERIFIED  = 0x04;
	private const FLAG_BACKUP_ALLOWED = 0x08;
	private const FLAG_BACKED_UP      = 0x10;
	private const FLAG_HAS_CREDENTIAL = 0x40;
	private const FLAG_HAS_EXTENSIONS = 0x80;

	/**
	 * Creates the verifier of one website.
	 *
	 * @param string   $relying_party_id Domain of the website, without scheme and port.
	 * @param string[] $allowed_origins  Exact addresses of the app: scheme, domain and port, without a path.
	 */
	public function __construct( private string $relying_party_id, private array $allowed_origins ) {
	}

	/**
	 * Checks a new passkey.
	 *
	 * @param string $client_data_json          `response.clientDataJSON` (binary).
	 * @param string $attestation_object        `response.attestationObject` (binary).
	 * @param string $challenge                 The challenge kept on the server (binary).
	 * @param bool   $needs_user_verification   Whether the device must have checked the person (PIN, finger, face).
	 * @return PasskeyCredential To be stored for the signed-in user.
	 * @throws PasskeyVerificationException When anything is not right.
	 */
	public function verify_registration( string $client_data_json, string $attestation_object, string $challenge, bool $needs_user_verification = true ): PasskeyCredential {
		$this->check_client_data( $client_data_json, self::TYPE_REGISTRATION, $challenge );

		if ( strlen( $attestation_object ) > self::MAXIMUM_INPUT_LENGTH ) {
			throw new PasskeyVerificationException( 'The attestation is too long.' );
		}
		$attestation        = CborDecoder::decode( $attestation_object );
		$authenticator_data = is_array( $attestation ) ? ( $attestation['authData'] ?? null ) : null;
		if ( ! is_string( $authenticator_data ) ) {
			throw new PasskeyVerificationException( 'The attestation has no data of the device.' );
		}

		$header = $this->read_header( $authenticator_data, $needs_user_verification );
		if ( ! ( $header['flags'] & self::FLAG_HAS_CREDENTIAL ) ) {
			throw new PasskeyVerificationException( 'The device sent no passkey.' );
		}
		$credential = $this->read_credential( $authenticator_data );
		$this->check_end( $authenticator_data, $credential['end'], $header['flags'] );

		return new PasskeyCredential( $credential['id'], $credential['algorithm'], $credential['public_key'], $header['counter'] );
	}

	/**
	 * Checks a sign-in with a stored passkey.
	 *
	 * @param PasskeyCredential $credential              The stored passkey with the id the browser sent.
	 * @param string            $client_data_json        `response.clientDataJSON` (binary).
	 * @param string            $authenticator_data      `response.authenticatorData` (binary).
	 * @param string            $signature               `response.signature` (binary).
	 * @param string            $challenge               The challenge kept on the server (binary).
	 * @param bool              $needs_user_verification Whether the device must have checked the person.
	 * @return PasskeyCredential The passkey with its new counter, to be stored.
	 * @throws PasskeyVerificationException When anything is not right.
	 */
	public function verify_sign_in( PasskeyCredential $credential, string $client_data_json, string $authenticator_data, string $signature, string $challenge, bool $needs_user_verification = true ): PasskeyCredential {
		$this->check_client_data( $client_data_json, self::TYPE_SIGN_IN, $challenge );

		$header = $this->read_header( $authenticator_data, $needs_user_verification );
		$end    = self::HEADER_LENGTH;
		if ( $header['flags'] & self::FLAG_HAS_CREDENTIAL ) {
			$end = $this->read_credential( $authenticator_data )['end'];
		}
		$this->check_end( $authenticator_data, $end, $header['flags'] );

		$signed_message = $authenticator_data . hash( 'sha256', $client_data_json, true );
		if ( ! CosePublicKey::is_signature_valid( $credential->algorithm, $credential->public_key, $signed_message, $signature ) ) {
			throw new PasskeyVerificationException( 'The signature is not valid.' );
		}

		// A counter that does not grow means that the passkey was copied.
		if ( ( $header['counter'] || $credential->signature_counter ) && $header['counter'] <= $credential->signature_counter ) {
			throw new PasskeyVerificationException( 'The counter did not grow. The passkey may have been copied.' );
		}

		return new PasskeyCredential( $credential->id, $credential->algorithm, $credential->public_key, $header['counter'] );
	}

	/**
	 * Checks what the browser itself says: purpose, challenge and address.
	 *
	 * @param string $client_data_json JSON of the browser.
	 * @param string $expected_type    Making or using a passkey.
	 * @param string $challenge        The challenge kept on the server.
	 * @return void
	 * @throws PasskeyVerificationException When anything is not right.
	 */
	private function check_client_data( string $client_data_json, string $expected_type, string $challenge ): void {
		if ( strlen( $challenge ) < self::MINIMUM_CHALLENGE_LENGTH ) {
			throw new PasskeyVerificationException( 'The challenge is missing or too short.' );
		}
		if ( strlen( $client_data_json ) > self::MAXIMUM_INPUT_LENGTH ) {
			throw new PasskeyVerificationException( 'The data of the browser is too long.' );
		}
		$client_data = json_decode( $client_data_json, true, 8 );
		if ( ! is_array( $client_data ) ) {
			throw new PasskeyVerificationException( 'The data of the browser cannot be read.' );
		}
		if ( ( $client_data['type'] ?? null ) !== $expected_type ) {
			throw new PasskeyVerificationException( 'The data is for another purpose.' );
		}
		$received_challenge = $client_data['challenge'] ?? null;
		if ( ! is_string( $received_challenge ) || ! hash_equals( Base64Url::encode( $challenge ), $received_challenge ) ) {
			throw new PasskeyVerificationException( 'The challenge is not the one that was given.' );
		}
		if ( ! in_array( $client_data['origin'] ?? null, $this->allowed_origins, true ) ) {
			throw new PasskeyVerificationException( 'The request comes from another website.' );
		}
		// The app is never shown inside another website.
		if ( false !== ( $client_data['crossOrigin'] ?? false ) || isset( $client_data['topOrigin'] ) ) {
			throw new PasskeyVerificationException( 'The request comes from a page inside another website.' );
		}
	}

	/**
	 * Reads and checks the first 37 bytes: website, flags and counter.
	 *
	 * @param string $authenticator_data      Data of the device.
	 * @param bool   $needs_user_verification Whether the device must have checked the person.
	 * @return array{flags: int, counter: int}
	 * @throws PasskeyVerificationException When anything is not right.
	 */
	private function read_header( string $authenticator_data, bool $needs_user_verification ): array {
		if ( strlen( $authenticator_data ) < self::HEADER_LENGTH || strlen( $authenticator_data ) > self::MAXIMUM_INPUT_LENGTH ) {
			throw new PasskeyVerificationException( 'The data of the device has a wrong length.' );
		}
		if ( ! hash_equals( hash( 'sha256', $this->relying_party_id, true ), substr( $authenticator_data, 0, self::HASH_LENGTH ) ) ) {
			throw new PasskeyVerificationException( 'The passkey belongs to another website.' );
		}
		$flags = ord( $authenticator_data[ self::HASH_LENGTH ] );
		if ( ! ( $flags & self::FLAG_USER_PRESENT ) ) {
			throw new PasskeyVerificationException( 'Nobody touched the device.' );
		}
		if ( $needs_user_verification && ! ( $flags & self::FLAG_USER_VERIFIED ) ) {
			throw new PasskeyVerificationException( 'The device did not check the person.' );
		}
		if ( ( $flags & self::FLAG_BACKED_UP ) && ! ( $flags & self::FLAG_BACKUP_ALLOWED ) ) {
			throw new PasskeyVerificationException( 'The flags of the device contradict each other.' );
		}
		$counter = 0;
		foreach ( str_split( substr( $authenticator_data, self::HASH_LENGTH + 1, 4 ) ) as $byte ) {
			$counter = ( $counter << 8 ) | ord( $byte );
		}
		return array(
			'flags'   => $flags,
			'counter' => $counter,
		);
	}

	/**
	 * Reads the passkey after the first 37 bytes.
	 *
	 * @param string $authenticator_data Data of the device.
	 * @return array{id: string, algorithm: int, public_key: string, end: int}
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private function read_credential( string $authenticator_data ): array {
		$position     = self::HEADER_LENGTH + self::MODEL_ID_LENGTH;
		$length_bytes = substr( $authenticator_data, $position, self::ID_LENGTH_LENGTH );
		if ( self::ID_LENGTH_LENGTH !== strlen( $length_bytes ) ) {
			throw new PasskeyVerificationException( 'The data of the device ends too early.' );
		}
		$id_length = ( ord( $length_bytes[0] ) << 8 ) | ord( $length_bytes[1] );
		$position += self::ID_LENGTH_LENGTH;
		$id        = substr( $authenticator_data, $position, $id_length );
		if ( 0 === $id_length || $id_length > self::MAXIMUM_ID_LENGTH || strlen( $id ) !== $id_length ) {
			throw new PasskeyVerificationException( 'The id of the passkey is not valid.' );
		}
		list( $cose_key, $end ) = CborDecoder::decode_at( $authenticator_data, $position + $id_length );
		$key                    = CosePublicKey::read( $cose_key );

		return array(
			'id'         => $id,
			'algorithm'  => $key['algorithm'],
			'public_key' => $key['public_key'],
			'end'        => $end,
		);
	}

	/**
	 * Only announced extensions may follow, and nothing after them.
	 *
	 * @param string $authenticator_data Data of the device.
	 * @param int    $end                Where the known part ends.
	 * @param int    $flags              Flags of the device.
	 * @return void
	 * @throws PasskeyVerificationException When there is more.
	 */
	private function check_end( string $authenticator_data, int $end, int $flags ): void {
		if ( $flags & self::FLAG_HAS_EXTENSIONS ) {
			list( $extensions, $end ) = CborDecoder::decode_at( $authenticator_data, $end );
			if ( ! is_array( $extensions ) ) {
				throw new PasskeyVerificationException( 'The extensions are not valid.' );
			}
		}
		if ( strlen( $authenticator_data ) !== $end ) {
			throw new PasskeyVerificationException( 'The data of the device is longer than it should be.' );
		}
	}
}
