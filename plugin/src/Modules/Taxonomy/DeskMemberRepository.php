<?php
/**
 * Who belongs to which desk.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each person of a desk.
 */
final class DeskMemberRepository extends Repository {

	/**
	 * Everybody of all desks.
	 *
	 * @return array<int, list<int>> Users by desk.
	 */
	public function get_all(): array {
		$members = array();
		foreach ( $this->database->select_rows( 'SELECT desk_id, user_id FROM %i ORDER BY desk_id, id', array( $this->get_full_table_name() ) ) as $row ) {
			$members[ (int) $row['desk_id'] ][] = (int) $row['user_id'];
		}
		return $members;
	}

	/**
	 * Replaces the people of a desk.
	 *
	 * @param int       $desk_id  The desk.
	 * @param list<int> $user_ids Its people. Empty when the desk is deleted.
	 */
	public function save( int $desk_id, array $user_ids ): void {
		$this->database->execute( 'DELETE FROM %i WHERE desk_id = %d', array( $this->get_full_table_name(), $desk_id ) );
		if ( $user_ids ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array_map(
					static fn( int $user_id ): array => array(
						'desk_id' => $desk_id,
						'user_id' => $user_id,
					),
					$user_ids
				)
			);
		}
	}

	/**
	 * An account was deleted.
	 *
	 * @param int $user_id The person.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_full_table_name(), $user_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'desk_members';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'      => 'int',
			'desk_id' => 'int',
			'user_id' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				desk_id bigint(20) unsigned NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY desk_user (desk_id,user_id),
				KEY user_id (user_id)';
	}
}
