<?php
/**
 * Connected AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Of codes and tokens only the hash is stored, so nobody can read them here.
 */
final class McpConnectionRepository extends Repository {

	/**
	 * The connection that a code was made for.
	 *
	 * @param string $hash SHA-256 of the code.
	 * @return array<string, mixed>|null
	 */
	public function find_by_code( string $hash ): ?array {
		return $this->find_row( 'SELECT * FROM %i WHERE code_hash = %s', array( $hash ) );
	}

	/**
	 * The connection with this token.
	 *
	 * @param string $hash SHA-256 of the token.
	 * @return array<string, mixed>|null
	 */
	public function find_by_token( string $hash ): ?array {
		return $this->find_row( 'SELECT * FROM %i WHERE token_hash = %s', array( $hash ) );
	}

	/**
	 * The connection with this renewal token, the newest or the one before.
	 *
	 * @param string $hash SHA-256 of the token.
	 * @return array<string, mixed>|null
	 */
	public function find_by_refresh_token( string $hash ): ?array {
		return $this->find_row( 'SELECT * FROM %i WHERE refresh_hash = %s', array( $hash ) ) ?? $this->find_row( 'SELECT * FROM %i WHERE old_refresh_hash = %s LIMIT 1', array( $hash ) );
	}

	/**
	 * Gives new tokens to a connection. Of two requests at the same moment only
	 * one wins.
	 *
	 * @param array<string, mixed> $row          The connection as it was read.
	 * @param string               $token_hash   Hash of the token.
	 * @param string               $token_until  When it ends.
	 * @param string               $refresh_hash Hash of the renewal token.
	 * @param string               $until        When the connection ends without use.
	 */
	public function renew( array $row, string $token_hash, string $token_until, string $refresh_hash, string $until ): bool {
		$now   = gmdate( 'Y-m-d H:i:s' );
		$query = 'UPDATE %i SET token_hash = %s, token_expires_at = %s, old_refresh_hash = refresh_hash, refresh_hash = %s, refreshed_at = %s, last_used_at = %s, expires_at = %s, updated_at = %s, lock_version = lock_version + 1 WHERE id = %d AND lock_version = %d AND revoked_at IS NULL';
		return 1 === $this->database->execute( $query, array( $this->get_full_table_name(), $token_hash, $token_until, $refresh_hash, $now, $now, $until, $now, $row['id'], $row['lock_version'] ) );
	}

	/**
	 * Remembers that it was used. Not a change that anybody has made.
	 *
	 * @param int $id The connection.
	 */
	public function mark_used( int $id ): void {
		$this->database->execute( 'UPDATE %i SET last_used_at = %s WHERE id = %d', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * Ends a connection at once.
	 *
	 * @param int $id The connection.
	 */
	public function end( int $id ): void {
		$this->database->execute( 'UPDATE %i SET revoked_at = %s, token_hash = NULL, refresh_hash = NULL WHERE id = %d AND revoked_at IS NULL', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * Ends all connections of a person, and codes that wait for an app.
	 *
	 * @param int $user_id The person.
	 */
	public function end_all( int $user_id ): void {
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->database->execute( 'UPDATE %i SET revoked_at = %s, token_hash = NULL, refresh_hash = NULL, updated_at = %s, lock_version = lock_version + 1 WHERE user_id = %d AND revoked_at IS NULL', array( $this->get_full_table_name(), $now, $now, $user_id ) );
	}

	/**
	 * Working connections of a person, the newest first.
	 *
	 * @param int $user_id The person.
	 * @return list<array<string, mixed>>
	 */
	public function find_active( int $user_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE user_id = %d AND token_hash IS NOT NULL AND revoked_at IS NULL AND expires_at > %s ORDER BY id DESC LIMIT 100', array( $this->get_full_table_name(), $user_id, gmdate( 'Y-m-d H:i:s' ) ) ) );
	}

	/**
	 * How many ended connections are older.
	 *
	 * @param string $before A moment in UTC.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE updated_at < %s AND ( revoked_at IS NOT NULL OR token_hash IS NULL OR expires_at < %s )', array( $this->get_full_table_name(), $before, $before ) );
	}

	/**
	 * Removes ended connections.
	 *
	 * @param string $before A moment in UTC.
	 * @param int    $most   How many at most.
	 * @return int How many were removed.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE updated_at < %s AND ( revoked_at IS NOT NULL OR token_hash IS NULL OR expires_at < %s ) LIMIT %d', array( $this->get_full_table_name(), $before, $before, $most ) );
	}

	/**
	 * One row.
	 *
	 * @param string       $query  Query with the table first.
	 * @param list<string> $values Values behind the table.
	 * @return array<string, mixed>|null
	 */
	private function find_row( string $query, array $values ): ?array {
		$row = $this->database->select_row( $query, array( $this->get_full_table_name(), ...$values ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'mcp_connections';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'               => 'int',
			'user_id'          => 'int',
			'client_id'        => 'text',
			'client_name'      => 'text',
			'client_host'      => 'text',
			'redirect_uri'     => 'text',
			'may_save_drafts'  => 'bool',
			'may_publish'      => 'bool',
			'code_hash'        => 'text',
			'code_challenge'   => 'text',
			'token_hash'       => 'text',
			'token_expires_at' => 'text',
			'refresh_hash'     => 'text',
			'old_refresh_hash' => 'text',
			'refreshed_at'     => 'text',
			'expires_at'       => 'text',
			'last_used_at'     => 'text',
			'revoked_at'       => 'text',
			'created_at'       => 'text',
			'created_by'       => 'int',
			'updated_at'       => 'text',
			'lock_version'     => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				client_id text NOT NULL,
				client_name varchar(120) NOT NULL,
				client_host varchar(190) NOT NULL,
				redirect_uri text NOT NULL,
				may_save_drafts tinyint(1) NOT NULL,
				may_publish tinyint(1) NOT NULL,
				code_hash char(64) NOT NULL,
				code_challenge char(43) NOT NULL,
				token_hash char(64) NULL,
				token_expires_at datetime NULL,
				refresh_hash char(64) NULL,
				old_refresh_hash char(64) NULL,
				refreshed_at datetime NULL,
				expires_at datetime NULL,
				last_used_at datetime NULL,
				revoked_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY code_hash (code_hash),
				UNIQUE KEY token_hash (token_hash),
				UNIQUE KEY refresh_hash (refresh_hash),
				KEY old_refresh_hash (old_refresh_hash),
				KEY user_id (user_id)';
	}
}
