<?php
/**
 * Table of the automations.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What happens by itself, and who has made it.
 */
final class AutomationRepository extends Repository {

	/**
	 * Those of an event that are on.
	 *
	 * @param string $event Its name.
	 * @return list<array<string, mixed>>
	 */
	public function find_active( string $event ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE is_active = 1 AND trigger_event = %s ORDER BY id LIMIT 100', array( $this->get_full_table_name(), $event ) ) );
	}

	/**
	 * Those whose time has come.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_due(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE is_active = 1 AND next_run_at <= %s ORDER BY next_run_at LIMIT 20', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ) ) ) );
	}

	/**
	 * Events that some automation waits for.
	 *
	 * @return list<string>
	 */
	public function find_used_events(): array {
		return array_map( strval( ... ), array_column( $this->database->select_rows( "SELECT DISTINCT trigger_event FROM %i WHERE is_active = 1 AND trigger_event <> ''", array( $this->get_full_table_name() ) ), 'trigger_event' ) );
	}

	/**
	 * How many are on.
	 */
	public function count_active(): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE is_active = 1', array( $this->get_full_table_name() ) );
	}

	/**
	 * Sets the next time, if nobody else has done it.
	 *
	 * @param int         $id   The automation.
	 * @param string      $old  Time that was found.
	 * @param string|null $next New time.
	 */
	public function move_time( int $id, string $old, ?string $next ): bool {
		return 1 === $this->database->execute( 'UPDATE %i SET next_run_at = %s WHERE id = %d AND next_run_at = %s', array( $this->get_full_table_name(), $next, $id, $old ) );
	}

	/**
	 * Removes one.
	 *
	 * @param int $id The automation.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'is_active' => 'is_active' );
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
		return 'automations';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'name'          => 'text',
			'trigger_event' => 'text',
			'schedule'      => 'json',
			'conditions'    => 'json',
			'steps'         => 'json',
			'is_active'     => 'bool',
			'user_id'       => 'int',
			'next_run_at'   => 'text',
			'pause_reason'  => 'text',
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
				name varchar(120) NOT NULL,
				trigger_event varchar(60) NOT NULL,
				schedule text NOT NULL,
				conditions text NOT NULL,
				steps longtext NOT NULL,
				is_active tinyint(1) NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				next_run_at datetime NULL,
				pause_reason varchar(300) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY active_next (is_active,next_run_at)';
	}
}
