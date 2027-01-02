<?php
/**
 * Keys of programs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the hash of a key is stored, so nobody can read it here.
 */
final class ApiKeyRepository extends Repository {

	/**
	 * The key with this hash.
	 *
	 * @param string $hash SHA-256 of the key.
	 * @return array<string, mixed>|null
	 */
	public function find_by_hash( string $hash ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE key_hash = %s', array( $this->get_full_table_name(), $hash ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Remembers that a key was used. Not a change that anybody has made.
	 *
	 * @param int $id The key.
	 */
	public function mark_used( int $id ): void {
		$this->database->execute( 'UPDATE %i SET last_used_at = %s WHERE id = %d', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * Ends all keys of a person.
	 *
	 * @param int $user_id The person.
	 */
	public function end_all( int $user_id ): void {
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->database->execute( 'UPDATE %i SET revoked_at = %s, updated_at = %s, lock_version = lock_version + 1 WHERE user_id = %d AND revoked_at IS NULL', array( $this->get_full_table_name(), $now, $now, $user_id ) );
	}

	/**
	 * How many keys work.
	 */
	public function count_active(): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE revoked_at IS NULL', array( $this->get_full_table_name() ) );
	}

	/**
	 * All keys, the newest first. There are only few.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY revoked_at IS NOT NULL, id DESC LIMIT 200', array( $this->get_full_table_name() ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'api_keys';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'name'              => 'text',
			'key_hash'          => 'text',
			'key_hint'          => 'text',
			'user_id'           => 'int',
			'permissions'       => 'json',
			'section_ids'       => 'json',
			'allowed_addresses' => 'json',
			'expires_at'        => 'text',
			'last_used_at'      => 'text',
			'revoked_at'        => 'text',
			'created_at'        => 'text',
			'created_by'        => 'int',
			'updated_at'        => 'text',
			'lock_version'      => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(120) NOT NULL,
				key_hash char(64) NOT NULL,
				key_hint varchar(20) NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				permissions text NOT NULL,
				section_ids text NOT NULL,
				allowed_addresses text NOT NULL,
				expires_at datetime NULL,
				last_used_at datetime NULL,
				revoked_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY key_hash (key_hash),
				KEY user_id (user_id)';
	}
}
