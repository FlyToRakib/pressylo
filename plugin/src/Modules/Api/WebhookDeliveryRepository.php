<?php
/**
 * Messages to other programs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each message to each address.
 */
final class WebhookDeliveryRepository extends Repository {

	/**
	 * Messages whose time has come, for addresses that are on.
	 *
	 * @param int $most At most so many.
	 * @return list<array<string, mixed>>
	 */
	public function find_due( int $most ): array {
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows(
				"SELECT d.* FROM %i d INNER JOIN %i w ON w.id = d.webhook_id AND w.status = 'active' WHERE d.status = 'waiting' AND d.next_try_at <= %s ORDER BY d.next_try_at, d.id LIMIT %d",
				array( $this->get_full_table_name(), $this->database->get_table( 'webhooks' ), gmdate( 'Y-m-d H:i:s' ), $most )
			)
		);
	}

	/**
	 * Takes a message, so no other process sends it at the same time.
	 *
	 * @param array<string, mixed> $row   The message.
	 * @param int                  $until When somebody else may try it, as Unix time.
	 */
	public function take( array $row, int $until ): bool {
		return 1 === $this->database->execute( "UPDATE %i SET attempt_count = attempt_count + 1, next_try_at = %s WHERE id = %d AND attempt_count = %d AND status = 'waiting'", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', $until ), $row['id'], $row['attempt_count'] ) );
	}

	/**
	 * Saves how a try ended.
	 *
	 * @param int         $id      The message.
	 * @param string      $status  "waiting", "done" or "failed".
	 * @param string|null $next    Moment of the next try.
	 * @param int         $code    Answer of the other side. 0 for none.
	 * @param string      $problem What went wrong.
	 */
	public function save_answer( int $id, string $status, ?string $next, int $code, string $problem ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'        => $status,
				'next_try_at'   => $next,
				'response_code' => $code,
				'problem'       => mb_substr( $problem, 0, 300 ),
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			'id = %d',
			array( $id )
		);
	}

	/**
	 * How many are older.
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
	 * @param int    $most   At most so many.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s LIMIT %d', array( $this->get_full_table_name(), $before, $most ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'webhook_id' => 'webhook_id',
			'status'     => 'status',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'id' => 'id' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'webhook_deliveries';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'webhook_id'    => 'int',
			'event'         => 'text',
			'delivery_key'  => 'text',
			'payload'       => 'json',
			'status'        => 'text',
			'attempt_count' => 'int',
			'next_try_at'   => 'text',
			'response_code' => 'int',
			'problem'       => 'text',
			'created_at'    => 'text',
			'created_by'    => 'int',
			'updated_at'    => 'text',
			'lock_version'  => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				webhook_id bigint(20) unsigned NOT NULL,
				event varchar(60) NOT NULL,
				delivery_key char(36) NOT NULL,
				payload mediumtext NOT NULL,
				status varchar(20) NOT NULL,
				attempt_count tinyint(3) unsigned NOT NULL,
				next_try_at datetime NULL,
				response_code smallint(5) unsigned NOT NULL,
				problem varchar(300) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY status_next (status,next_try_at),
				KEY webhook_id (webhook_id,id),
				KEY created_at (created_at)';
	}
}
