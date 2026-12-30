<?php
/**
 * Links and codes that open one thing once.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only a keyed hash is stored. Whoever reads the database cannot use it.
 */
final class AccessTokenRepository {

	private const DETAILS_PURPOSE = 'access_tokens.details';
	private const KEPT_SECONDS    = 30 * DAY_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor Hashes tokens and protects details.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * Makes a token.
	 *
	 * @param TokenPurpose         $purpose      What it is for.
	 * @param string               $subject_type "user" or "visitor".
	 * @param int                  $subject_id   Whose it is.
	 * @param array<string, mixed> $details      More to remember, encrypted.
	 * @param int                  $created_by   Who made it.
	 * @param string|null          $token        A code that people can type, else 256 random bits.
	 * @return string The token. It is never shown again.
	 */
	public function create( TokenPurpose $purpose, string $subject_type, int $subject_id, array $details = array(), int $created_by = 0, ?string $token = null ): string {
		$token ??= Base64Url::encode( random_bytes( 32 ) );
		$this->database->insert(
			'access_tokens',
			array(
				'purpose'           => $purpose->value,
				'token_hash'        => $this->hash( $purpose, $token ),
				'subject_type'      => $subject_type,
				'subject_id'        => $subject_id,
				'details_encrypted' => $details ? $this->encryptor->encrypt( (string) wp_json_encode( $details ), self::DETAILS_PURPOSE ) : '',
				'created_at'        => gmdate( 'Y-m-d H:i:s' ),
				'created_by'        => $created_by,
				'expires_at'        => gmdate( 'Y-m-d H:i:s', time() + $purpose->get_lifetime() ),
			)
		);
		return $token;
	}

	/**
	 * Looks at a token without using it.
	 *
	 * @param TokenPurpose $purpose What it must be for.
	 * @param string       $token   What somebody sent.
	 * @return array{id: int, subject_type: string, subject_id: int, details: array<string, mixed>}|null
	 */
	public function find( TokenPurpose $purpose, string $token ): ?array {
		$row = $this->database->select_row(
			'SELECT * FROM %i WHERE token_hash = %s AND used_at IS NULL AND expires_at > %s',
			array( $this->get_table(), $this->hash( $purpose, $token ), gmdate( 'Y-m-d H:i:s' ) )
		);
		return $row ? array(
			'id'           => (int) $row['id'],
			'subject_type' => (string) $row['subject_type'],
			'subject_id'   => (int) $row['subject_id'],
			'details'      => '' === $row['details_encrypted'] ? array() : (array) json_decode( $this->encryptor->decrypt( (string) $row['details_encrypted'], self::DETAILS_PURPOSE ), true ),
		) : null;
	}

	/**
	 * Uses a token. Of two requests in the same moment only one succeeds.
	 *
	 * @param TokenPurpose $purpose What it must be for.
	 * @param string       $token   What somebody sent.
	 * @return array{id: int, subject_type: string, subject_id: int, details: array<string, mixed>}|null
	 */
	public function take( TokenPurpose $purpose, string $token ): ?array {
		$found = $this->find( $purpose, $token );
		if ( ! $found ) {
			return null;
		}
		$changed = $this->database->execute( 'UPDATE %i SET used_at = %s WHERE id = %d AND used_at IS NULL', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $found['id'] ) );
		return 1 === $changed ? $found : null;
	}

	/**
	 * Removes all tokens of somebody. For short codes: the same digits may come again.
	 *
	 * @param TokenPurpose $purpose      What they are for.
	 * @param string       $subject_type "user" or "visitor".
	 * @param int          $subject_id   Whose they are.
	 */
	public function delete( TokenPurpose $purpose, string $subject_type, int $subject_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE subject_type = %s AND subject_id = %d AND purpose = %s', array( $this->get_table(), $subject_type, $subject_id, $purpose->value ) );
	}

	/**
	 * Removes tokens that nobody can use any more.
	 */
	public function delete_old(): void {
		$this->database->execute( 'DELETE FROM %i WHERE expires_at < %s', array( $this->get_table(), gmdate( 'Y-m-d H:i:s', time() - self::KEPT_SECONDS ) ) );
		// Anybody can ask for these without signing in.
		$this->database->execute( 'DELETE FROM %i WHERE purpose = %s AND expires_at < %s', array( $this->get_table(), TokenPurpose::PasskeyChallenge->value, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * What is stored instead of the token.
	 *
	 * @param TokenPurpose $purpose What it is for.
	 * @param string       $token   The token.
	 */
	private function hash( TokenPurpose $purpose, string $token ): string {
		return $this->encryptor->hash_for_search( $token, "access_tokens.{$purpose->value}" );
	}

	/**
	 * Full name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'access_tokens' );
	}
}
