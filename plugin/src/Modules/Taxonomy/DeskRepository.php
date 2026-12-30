<?php
/**
 * The desks of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A desk is a team, e.g. "Night desk". It looks after some sections.
 */
final class DeskRepository extends Repository {

	/**
	 * All desks, by name.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function get_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY name, id LIMIT 500', array( $this->get_full_table_name() ) ) );
	}

	/**
	 * Removes a desk.
	 *
	 * @param int $id The desk.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * An account was deleted: its desks have no lead for now.
	 *
	 * @param int $user_id The person.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'UPDATE %i SET lead_user_id = 0 WHERE lead_user_id = %d', array( $this->get_full_table_name(), $user_id ) );
	}

	/**
	 * Head of a desk.
	 *
	 * @param int $id The desk. 0 for none.
	 * @return list<int> One person or nobody.
	 */
	public function find_leads( int $id ): array {
		$desk = $id ? $this->find( $id, AccessScope::everything() ) : null;
		return array_values( array_filter( array( $desk['lead_user_id'] ?? 0 ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'desks';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'name'         => 'text',
			'lead_user_id' => 'int',
			'section_ids'  => 'json',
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
				name varchar(100) NOT NULL,
				lead_user_id bigint(20) unsigned NOT NULL,
				section_ids text NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id)';
	}
}
