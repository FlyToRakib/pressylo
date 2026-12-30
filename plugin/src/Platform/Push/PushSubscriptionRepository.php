<?php
/**
 * Devices that get push messages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The keys of a device are encrypted. Devices of the staff belong to a session:
 * when it ends, they get nothing more.
 */
final class PushSubscriptionRepository {

	public const STAFF  = 'staff';
	public const READER = 'reader';

	/**
	 * One person has at most so many devices. The oldest is forgotten.
	 */
	private const MOST_FOR_EACH = 10;

	private const PURPOSE = 'push_subscriptions.keys';

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor Protects the keys.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * Remembers a device of the staff. If somebody else used it before, it is
	 * theirs no more.
	 *
	 * @param int    $user_id    Person.
	 * @param string $session_id Session in which it was switched on.
	 * @param string $endpoint   Address of the push service.
	 * @param string $key        Key of the browser, encoded.
	 * @param string $secret     Secret of the browser, encoded.
	 */
	public function save_for_staff( int $user_id, string $session_id, string $endpoint, string $key, string $secret ): void {
		$keys  = $this->seal( $key, $secret );
		$now   = gmdate( 'Y-m-d H:i:s' );
		$table = $this->get_table();
		$this->database->execute(
			"INSERT INTO %i ( endpoint, endpoint_hash, user_id, session_id, keys_encrypted, audience, last_seen_at ) VALUES ( %s, %s, %d, %s, %s, 'staff', %s )
			ON DUPLICATE KEY UPDATE user_id = %d, session_id = %s, keys_encrypted = %s, audience = 'staff', last_seen_at = %s",
			array( $table, $endpoint, hash( 'sha256', $endpoint ), $user_id, $session_id, $keys, $now, $user_id, $session_id, $keys, $now )
		);
		$ids = array_map( intval( ... ), array_column( $this->database->select_rows( "SELECT id FROM %i WHERE user_id = %d AND audience = 'staff' ORDER BY last_seen_at DESC, id DESC", array( $table, $user_id ) ), 'id' ) );
		foreach ( array_slice( $ids, self::MOST_FOR_EACH ) as $old_id ) {
			$this->delete( $old_id );
		}
	}

	/**
	 * Devices of a person of the staff.
	 *
	 * @param int          $user_id     Person.
	 * @param list<string> $session_ids Sessions that are not over.
	 * @return list<array{id: int, endpoint: string, key: string, secret: string}>
	 */
	public function get_for_staff( int $user_id, array $session_ids ): array {
		$devices = array();
		foreach ( $this->database->select_rows( "SELECT id, session_id, endpoint, keys_encrypted FROM %i WHERE user_id = %d AND audience = 'staff'", array( $this->get_table(), $user_id ) ) as $row ) {
			if ( ! in_array( $row['session_id'], $session_ids, true ) ) {
				$this->delete( (int) $row['id'] );
				continue;
			}
			$devices[] = $this->open( $row );
		}
		return $devices;
	}

	/**
	 * Protects the keys of a device.
	 *
	 * @param string $key    Key of the browser, encoded.
	 * @param string $secret Secret of the browser, encoded.
	 */
	public function seal( string $key, string $secret ): string {
		return $this->encryptor->encrypt(
			(string) wp_json_encode(
				array(
					'key'    => $key,
					'secret' => $secret,
				)
			),
			self::PURPOSE
		);
	}

	/**
	 * A device as PushSender wants it.
	 *
	 * @param array<string, mixed> $row "id", "endpoint" and "keys_encrypted".
	 * @return array{id: int, endpoint: string, key: string, secret: string}
	 */
	public function open( array $row ): array {
		$keys = json_decode( $this->encryptor->decrypt( (string) $row['keys_encrypted'], self::PURPOSE ), true );
		return array(
			'id'       => (int) $row['id'],
			'endpoint' => (string) $row['endpoint'],
			'key'      => (string) ( $keys['key'] ?? '' ),
			'secret'   => (string) ( $keys['secret'] ?? '' ),
		);
	}

	/**
	 * Whether this can be a device.
	 *
	 * @param string $endpoint Address of the push service.
	 * @param string $key      Key of the browser, encoded.
	 * @param string $secret   Secret of the browser, encoded.
	 */
	public static function is_device( string $endpoint, string $key, string $secret ): bool {
		return str_starts_with( $endpoint, 'https://' ) && false !== wp_http_validate_url( $endpoint ) && 65 === strlen( (string) Base64Url::decode( $key ) ) && 16 === strlen( (string) Base64Url::decode( $secret ) );
	}

	/**
	 * Forgets a device.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_table(), $id ) );
	}

	/**
	 * Forgets a device of a person by its address.
	 *
	 * @param int    $user_id  Person.
	 * @param string $endpoint Address of the push service.
	 */
	public function delete_by_address( int $user_id, string $endpoint ): void {
		$this->database->execute( 'DELETE FROM %i WHERE endpoint_hash = %s AND user_id = %d', array( $this->get_table(), hash( 'sha256', $endpoint ), $user_id ) );
	}

	/**
	 * Forgets a person whose account is deleted.
	 *
	 * @param int $user_id Account.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'push_subscriptions' );
	}

	/**
	 * The table.
	 */
	public static function get_table_definition(): string {
		return "
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned DEFAULT NULL,
				session_id varchar(16) NOT NULL DEFAULT '',
				endpoint text NOT NULL,
				endpoint_hash char(64) NOT NULL,
				keys_encrypted varchar(600) NOT NULL,
				audience varchar(10) NOT NULL,
				wants_breaking tinyint(1) unsigned NOT NULL DEFAULT 0,
				language varchar(20) NOT NULL DEFAULT '',
				sent_on date DEFAULT NULL,
				sent_count smallint(5) unsigned NOT NULL DEFAULT 0,
				last_seen_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY endpoint_hash (endpoint_hash),
				KEY user_id (user_id),
				KEY audience_breaking (audience,wants_breaking,id)";
	}
}
