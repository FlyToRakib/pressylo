<?php
/**
 * Remembers requests that were already done.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\DatabaseException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A phone with a weak connection sends a request again when it got no answer.
 * With the same key the work is done once, and the first answer comes again.
 */
final class IdempotencyKeyRepository {

	private const TABLE   = 'idempotency_keys';
	private const PURPOSE = 'idempotency_keys.result';

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor The answers may contain personal data.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * Takes a key in the open transaction. When the same request is running
	 * right now, this waits for its end.
	 *
	 * @param string $key          What the app sent, joined with user and action.
	 * @param string $request_hash Sum of the input.
	 * @return array<string, mixed>|null The first answer, or null when the work is still to do.
	 * @throws ActionException   When the key was used for something else.
	 * @throws DatabaseException When the database fails.
	 */
	public function take( string $key, string $request_hash ): ?array {
		$key_hash = hash( 'sha256', $key );
		try {
			$this->database->insert(
				self::TABLE,
				array(
					'key_hash'         => $key_hash,
					'request_hash'     => $request_hash,
					'result_encrypted' => '',
					'expires_at'       => gmdate( 'Y-m-d H:i:s', time() + WEEK_IN_SECONDS ),
				)
			);
			return null;
		} catch ( DatabaseException $error ) {
			if ( ! $error->is_duplicate() ) {
				throw $error;
			}
		}
		// The other request may have been saved after our transaction began, so the newest row is read.
		$row = $this->database->select_row( 'SELECT request_hash, result_encrypted FROM %i WHERE key_hash = %s LOCK IN SHARE MODE', array( $this->database->get_table( self::TABLE ), $key_hash ) );
		if ( ! $row || ! hash_equals( (string) $row['request_hash'], $request_hash ) ) {
			throw new ActionException( 'idempotency_key_reused', esc_html__( 'This request was already sent with other data.', 'pressylo' ), 409 );
		}
		return (array) json_decode( $this->encryptor->decrypt( (string) $row['result_encrypted'], self::PURPOSE ), true );
	}

	/**
	 * Keeps the answer for a repeated request.
	 *
	 * @param string               $key    The same key.
	 * @param array<string, mixed> $result The answer.
	 */
	public function save_result( string $key, array $result ): void {
		$this->database->update( self::TABLE, array( 'result_encrypted' => $this->encryptor->encrypt( (string) wp_json_encode( $result ), self::PURPOSE ) ), 'key_hash = %s', array( hash( 'sha256', $key ) ) );
	}

	/**
	 * Removes keys that are older than a week.
	 */
	public function delete_old(): void {
		$this->database->execute( 'DELETE FROM %i WHERE expires_at < %s', array( $this->database->get_table( self::TABLE ), gmdate( 'Y-m-d H:i:s' ) ) );
	}
}
