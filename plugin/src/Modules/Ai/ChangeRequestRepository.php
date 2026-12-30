<?php
/**
 * Changes that AI has prepared.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each one waits for the person it was made for.
 */
final class ChangeRequestRepository extends Repository {

	/**
	 * A change of a person.
	 *
	 * @param int $id      Its number.
	 * @param int $user_id The person.
	 * @return array<string, mixed>|null
	 */
	public function find_own( int $id, int $user_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE id = %d AND user_id = %d', array( $this->get_full_table_name(), $id, $user_id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Changes of a person, the newest first.
	 *
	 * @param int $user_id The person.
	 * @return list<array<string, mixed>>
	 */
	public function find_all_for( int $user_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT 100', array( $this->get_full_table_name(), $user_id ) ) );
	}

	/**
	 * How many wait for a person.
	 *
	 * @param int $user_id The person.
	 */
	public function count_waiting( int $user_id ): int {
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE user_id = %d AND status = 'waiting' AND expires_at > %s", array( $this->get_full_table_name(), $user_id, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Takes a waiting change. Only one request can do that.
	 *
	 * @param int    $id     The change.
	 * @param string $status Its new state.
	 */
	public function take( int $id, string $status ): bool {
		return 1 === $this->database->execute( "UPDATE %i SET status = %s, updated_at = %s WHERE id = %d AND status = 'waiting' AND expires_at > %s", array( $this->get_full_table_name(), $status, gmdate( 'Y-m-d H:i:s' ), $id, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Saves how it went.
	 *
	 * @param int    $id     The change.
	 * @param string $status Its state.
	 * @param string $result One sentence.
	 */
	public function finish( int $id, string $status, string $result ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status' => $status,
				'result' => mb_substr( $result, 0, 500 ),
			),
			'id = %d',
			array( $id )
		);
	}

	/**
	 * How many old ones there are.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Deletes old ones.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   How many at once.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $before, $most ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'change_requests';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'user_id'      => 'int',
			'origin'       => 'text',
			'origin_name'  => 'text',
			'action'       => 'text',
			'input'        => 'json',
			'preview'      => 'json',
			'reason'       => 'text',
			'status'       => 'text',
			'result'       => 'text',
			'expires_at'   => 'text',
			'created_at'   => 'text',
			'created_by'   => 'int',
			'updated_at'   => 'text',
			'lock_version' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				origin varchar(12) NOT NULL,
				origin_name varchar(120) NOT NULL,
				action varchar(100) NOT NULL,
				input longtext NOT NULL,
				preview longtext NOT NULL,
				reason varchar(500) NOT NULL,
				status varchar(12) NOT NULL,
				result varchar(500) NOT NULL,
				expires_at datetime NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY user_status (user_id,status),
				KEY created_at (created_at)';
	}
}
