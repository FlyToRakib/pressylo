<?php
/**
 * News tips.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What readers wrote is protected with the key of the website.
 */
final class NewsTipRepository extends Repository {

	public const STATES = array( 'new', 'open', 'used' );

	/**
	 * Tips that are older.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 * @return list<array<string, mixed>>
	 */
	public function find_older( string $before, int $most ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE created_at < %s ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $before, $most ) ) );
	}

	/**
	 * The next tips by their number.
	 *
	 * @param int $after_id Only later ones.
	 * @param int $most     At most so many.
	 * @return list<array<string, mixed>>
	 */
	public function find_next( int $after_id, int $most ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE id > %d ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $after_id, $most ) ) );
	}

	/**
	 * How many are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Deletes one.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'status' => 'status' );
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
	 * Gives everything that is not finished to another person.
	 *
	 * @param int $user_id     Who had it.
	 * @param int $new_user_id Who gets it, or 0 for everybody who may see tips.
	 * @return int How many.
	 */
	public function give_open_to( int $user_id, int $new_user_id ): int {
		return $this->database->execute(
			'UPDATE %i SET assigned_to = %d, lock_version = lock_version + 1 WHERE assigned_to = %d AND status IN ( %s, %s )',
			array( $this->get_full_table_name(), $new_user_id, $user_id, 'new', 'open' )
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'news_tips';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'subject_encrypted' => 'text',
			'body_encrypted'    => 'text',
			'contact_encrypted' => 'text',
			'files_encrypted'   => 'text',
			'file_count'        => 'int',
			'status'            => 'text',
			'assigned_to'       => 'int',
			'assignment_id'     => 'int',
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
				subject_encrypted text NOT NULL,
				body_encrypted mediumtext NOT NULL,
				contact_encrypted text NOT NULL,
				files_encrypted text NOT NULL,
				file_count tinyint(3) unsigned NOT NULL,
				status varchar(20) NOT NULL,
				assigned_to bigint(20) unsigned NOT NULL,
				assignment_id bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY status_created (status,created_at)';
	}
}
