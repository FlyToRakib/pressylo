<?php
/**
 * Passkeys of all users.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\DatabaseException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the public part is stored.
 */
final class PasskeyRepository {

	public const MOST_PASSKEYS = 10;

	/**
	 * The database.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Passkeys of a user.
	 *
	 * @param int $user_id WordPress user.
	 * @return list<array{id: int, name: string, created_at: string, last_used_at: string|null, credential_id: string}>
	 */
	public function get_for( int $user_id ): array {
		return array_map(
			static fn( array $row ): array => array(
				'id'            => (int) $row['id'],
				'name'          => (string) $row['name'],
				'created_at'    => (string) $row['created_at'],
				'last_used_at'  => $row['last_used_at'],
				'credential_id' => (string) $row['credential_id'],
			),
			$this->database->select_rows( 'SELECT id, name, created_at, last_used_at, credential_id FROM %i WHERE user_id = %d ORDER BY id', array( $this->get_table(), $user_id ) )
		);
	}

	/**
	 * How many a user has.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function count_for( int $user_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * The passkey that a browser names.
	 *
	 * @param string $credential_id Its id (binary).
	 * @return array{id: int, user_id: int, credential: PasskeyCredential}|null
	 */
	public function find( string $credential_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE credential_id_hash = %s', array( $this->get_table(), hash( 'sha256', $credential_id ) ) );
		return $row ? array(
			'id'         => (int) $row['id'],
			'user_id'    => (int) $row['user_id'],
			'credential' => new PasskeyCredential( $credential_id, (int) $row['algorithm'], self::decode_key( (string) $row['public_key'] ), (int) $row['signature_counter'] ),
		) : null;
	}

	/**
	 * Stores a new one.
	 *
	 * @param int               $user_id    WordPress user.
	 * @param PasskeyCredential $credential The passkey.
	 * @param string            $name       Name that the person gave.
	 * @return int|null Its id. Null when it is stored already.
	 * @throws DatabaseException When it cannot be stored.
	 */
	public function insert( int $user_id, PasskeyCredential $credential, string $name ): ?int {
		try {
			return $this->database->insert(
				'passkeys',
				array(
					'user_id'            => $user_id,
					'credential_id'      => Base64Url::encode( $credential->id ),
					'credential_id_hash' => hash( 'sha256', $credential->id ),
					'public_key'         => Base64Url::encode( $credential->public_key ),
					'algorithm'          => $credential->algorithm,
					'signature_counter'  => $credential->signature_counter,
					'name'               => $name,
					'created_at'         => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		} catch ( DatabaseException $error ) {
			if ( $error->is_duplicate() ) {
				return null;
			}
			throw $error;
		}
	}

	/**
	 * Saves the counter after a sign-in.
	 *
	 * @param int               $id         Row.
	 * @param PasskeyCredential $credential With its new counter.
	 * @return bool False when the counter was used by another request in the meantime.
	 */
	public function save_use( int $id, PasskeyCredential $credential ): bool {
		$counter = $credential->signature_counter;
		return 0 === $counter
			? $this->database->execute( 'UPDATE %i SET last_used_at = %s WHERE id = %d', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $id ) ) >= 0
			: 1 === $this->database->execute( 'UPDATE %i SET last_used_at = %s, signature_counter = %d WHERE id = %d AND signature_counter < %d', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $counter, $id, $counter ) );
	}

	/**
	 * Changes the name of a passkey of your own.
	 *
	 * @param int    $user_id WordPress user.
	 * @param int    $id      Row.
	 * @param string $name    New name.
	 */
	public function rename( int $user_id, int $id, string $name ): void {
		$this->database->update( 'passkeys', array( 'name' => $name ), 'id = %d AND user_id = %d', array( $id, $user_id ) );
	}

	/**
	 * Removes one passkey of a user, or all.
	 *
	 * @param int $user_id WordPress user.
	 * @param int $id      Row, or 0 for all.
	 * @return int How many.
	 */
	public function delete( int $user_id, int $id = 0 ): int {
		return 0 === $id
			? $this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) )
			: $this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND id = %d', array( $this->get_table(), $user_id, $id ) );
	}

	/**
	 * Key as it was before it was stored as text.
	 *
	 * @param string $text Stored text.
	 */
	private static function decode_key( string $text ): string {
		return Base64Url::decode( $text ) ?? '';
	}

	/**
	 * Full name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'passkeys' );
	}
}
