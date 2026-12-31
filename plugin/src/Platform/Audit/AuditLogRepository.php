<?php
/**
 * Reads the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writing is in AuditLog.
 */
final class AuditLogRepository extends Repository {

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return AuditLog::TABLE;
	}

	/**
	 * Its columns.
	 *
	 * @return array<string, string>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'entry_group'  => 'text',
			'actor_id'     => 'int',
			'actor_name'   => 'text',
			'surface'      => 'text',
			'surface_id'   => 'int',
			'address'      => 'text',
			'action'       => 'text',
			'record_type'  => 'text',
			'record_id'    => 'int',
			'record_label' => 'text',
			'changes'      => 'json',
			'revision_id'  => 'int',
			'reason'       => 'text',
			'request_id'   => 'text',
			'line_count'   => 'int',
			'created_at'   => 'text',
		);
	}

	/**
	 * Its filters.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'entry_group' => 'entry_group',
			'actor_id'    => 'actor_id',
			'action'      => 'action',
			'record_type' => 'record_type',
			'record_id'   => 'record_id',
			'surface'     => 'surface',
			'request_id'  => 'request_id',
		);
	}

	/**
	 * Filters by days of the newspaper, not of the server.
	 *
	 * @param string      $filter     Name of the filter.
	 * @param mixed       $wanted     Its value.
	 * @param string[]    $conditions Conditions so far.
	 * @param list<mixed> $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool {
		if ( 'is_first_line' === $filter ) {
			$conditions[] = 'line_count > 0';
			return true;
		}
		if ( 'from' !== $filter && 'to' !== $filter ) {
			return false;
		}
		$midnight     = date_create_immutable( "{$wanted} 00:00:00" . ( 'to' === $filter ? ' +1 day' : '' ), wp_timezone() );
		$conditions[] = 'from' === $filter ? 'created_at >= %s' : 'created_at < %s';
		$values[]     = gmdate( 'Y-m-d H:i:s', $midnight ? $midnight->getTimestamp() : 0 );
		return true;
	}

	/**
	 * A large part of the log, the newest first.
	 *
	 * @param array<string, mixed> $filters   What is wanted.
	 * @param int                  $before_id Entries before this one. 0 for the newest.
	 * @param int                  $limit     Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_page( array $filters, int $before_id, int $limit ): array {
		$conditions = array( 'id < %d' );
		$values     = array( $before_id > 0 ? $before_id : PHP_INT_MAX );
		$this->add_filters( $filters, $conditions, $values );
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE ' . implode( ' AND ', $conditions ) . ' ORDER BY id DESC LIMIT %d', array( $this->get_full_table_name(), ...$values, $limit ) ) );
	}

	/**
	 * How many entries of a group are older than a moment.
	 *
	 * @param AuditGroup $group  A group.
	 * @param string     $before A moment in UTC.
	 */
	public function count_older( AuditGroup $group, string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE entry_group = %s AND created_at < %s', array( $this->get_full_table_name(), $group->value, $before ) );
	}

	/**
	 * Removes old entries. Only the retention job calls this.
	 *
	 * @param AuditGroup $group  A group.
	 * @param string     $before A moment in UTC.
	 * @param int        $limit  Most entries.
	 * @return int How many were removed.
	 */
	public function delete_older( AuditGroup $group, string $before, int $limit ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE entry_group = %s AND created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_full_table_name(), $group->value, $before, $limit ) );
	}

	/**
	 * Empties internet addresses. Nothing else of an entry is ever changed.
	 *
	 * @param int    $after_id Entries up to this one are done.
	 * @param string $before   A moment in UTC.
	 * @param int    $limit    Most entries.
	 * @return int The last entry that is done now.
	 */
	public function empty_addresses( int $after_id, string $before, int $limit ): int {
		$table   = $this->get_full_table_name();
		$last_id = (int) $this->database->select_value( 'SELECT MAX(id) FROM ( SELECT id FROM %i WHERE id > %d AND created_at < %s ORDER BY id LIMIT %d ) old_entries', array( $table, $after_id, $before, $limit ) );
		if ( $last_id > 0 ) {
			$this->database->execute( "UPDATE %i SET address = '' WHERE id > %d AND id <= %d AND created_at < %s", array( $table, $after_id, $last_id, $before ) );
		}
		return max( $after_id, $last_id );
	}
}
