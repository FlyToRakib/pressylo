<?php
/**
 * Messages about visits.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Written fast, read in order, and deleted as soon as they are added up.
 */
final class MetricEventRepository extends Repository {

	/**
	 * Keeps a message until the next minute.
	 *
	 * @param string               $visitor Mark of the visitor for today.
	 * @param array<string, mixed> $payload The message.
	 */
	public function add( string $visitor, array $payload ): void {
		$this->database->insert(
			$this->get_table_name(),
			array(
				'received_at'      => gmdate( 'Y-m-d H:i:s' ),
				'visitor_day_hash' => $visitor,
				'payload'          => (string) wp_json_encode( $payload ),
			)
		);
	}

	/**
	 * The oldest messages. Another process waits for us.
	 *
	 * @param int $limit Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function take( int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY id LIMIT %d FOR UPDATE', array( $this->get_full_table_name(), $limit ) ) );
	}

	/**
	 * Removes what was added up.
	 *
	 * @param int $id Up to this message.
	 */
	public function forget_until( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id <= %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * How many messages are older than a moment.
	 *
	 * @param string $moment In UTC.
	 */
	public function count_older( string $moment ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE received_at < %s', array( $this->get_full_table_name(), $moment ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'metric_events';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'               => 'int',
			'received_at'      => 'text',
			'visitor_day_hash' => 'text',
			'payload'          => 'json',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				received_at datetime NOT NULL,
				visitor_day_hash char(32) NOT NULL,
				payload text NOT NULL,
				PRIMARY KEY  (id)';
	}
}
