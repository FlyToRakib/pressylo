<?php
/**
 * Table of what automations have done.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each automation and event, so nothing is done twice.
 */
final class AutomationRunRepository extends Repository {

	/**
	 * Adds a run, once for each event.
	 *
	 * @param int    $automation_id The automation.
	 * @param string $event_key     The same for the same event.
	 * @param string $event         Name of the event.
	 * @param int    $article_id    The article, or 0.
	 * @return bool Whether it is new.
	 */
	public function add( int $automation_id, string $event_key, string $event, int $article_id ): bool {
		$now = gmdate( 'Y-m-d H:i:s' );
		return 1 === $this->database->execute(
			"INSERT IGNORE INTO %i (automation_id, event_key, event, article_id, status, results, created_at, updated_at, created_by, lock_version) VALUES (%d, %s, %s, %d, 'waiting', '[]', %s, %s, 0, 1)",
			array( $this->get_full_table_name(), $automation_id, sha1( $event_key ), $event, $article_id, $now, $now )
		);
	}

	/**
	 * Takes the next one. Nobody else gets it.
	 *
	 * @return array<string, mixed>|null
	 */
	public function take_next(): ?array {
		$ids = array_column( $this->database->select_rows( "SELECT id FROM %i WHERE status = 'waiting' ORDER BY id LIMIT 20", array( $this->get_full_table_name() ) ), 'id' );
		foreach ( $ids as $id ) {
			if ( 1 === $this->database->execute( "UPDATE %i SET status = 'running', updated_at = %s, lock_version = lock_version + 1 WHERE id = %d AND status = 'waiting'", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $id ) ) ) {
				return $this->find( (int) $id, AccessScope::everything() );
			}
		}
		return null;
	}

	/**
	 * Runs that were cut off have failed.
	 *
	 * @param string $before Begun before this moment.
	 */
	public function end_stuck( string $before ): void {
		$this->database->execute( "UPDATE %i SET status = 'failed' WHERE status = 'running' AND updated_at < %s", array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Whether something waits.
	 */
	public function has_waiting(): bool {
		return null !== $this->database->select_value( "SELECT id FROM %i WHERE status = 'waiting' LIMIT 1", array( $this->get_full_table_name() ) );
	}

	/**
	 * Removes everything of an automation.
	 *
	 * @param int $automation_id The automation.
	 */
	public function forget_automation( int $automation_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE automation_id = %d', array( $this->get_full_table_name(), $automation_id ) );
	}

	/**
	 * How many are older.
	 *
	 * @param string $before A moment.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Removes old ones.
	 *
	 * @param string $before A moment.
	 * @param int    $most   At most so many.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_full_table_name(), $before, $most ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'automation_id' => 'automation_id',
			'status'        => 'status',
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
		return 'automation_runs';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'automation_id' => 'int',
			'event_key'     => 'text',
			'event'         => 'text',
			'article_id'    => 'int',
			'status'        => 'text',
			'results'       => 'json',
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
				automation_id bigint(20) unsigned NOT NULL,
				event_key char(40) NOT NULL,
				event varchar(60) NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				status varchar(12) NOT NULL,
				results longtext NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY automation_event (automation_id,event_key),
				KEY status_id (status,id),
				KEY created_at (created_at)';
	}
}
