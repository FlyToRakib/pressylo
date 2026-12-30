<?php
/**
 * Views of lists that people have saved.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A view is a name for filters, columns and order of one list.
 */
final class SavedViewRepository extends Repository {

	public const MOST_FOR_EACH = 50;

	/**
	 * Own views and the ones shared by others.
	 *
	 * @param int    $user_id The person.
	 * @param string $screen  E.g. "accounts".
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $user_id, string $screen ): array {
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE screen = %s AND ( user_id = %d OR is_shared = 1 ) ORDER BY name, id LIMIT 200', array( $this->get_full_table_name(), $screen, $user_id ) );
		return array_map( $this->convert_row( ... ), $rows );
	}

	/**
	 * How many views somebody has.
	 *
	 * @param int $user_id The person.
	 */
	public function count_own( int $user_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', array( $this->get_full_table_name(), $user_id ) );
	}

	/**
	 * Removes a view of a person.
	 *
	 * @param int $id      The view.
	 * @param int $user_id The person.
	 * @return bool False when it is not theirs.
	 */
	public function delete_own( int $id, int $user_id ): bool {
		return 1 === $this->database->execute( 'DELETE FROM %i WHERE id = %d AND user_id = %d', array( $this->get_full_table_name(), $id, $user_id ) );
	}

	/**
	 * Removes everything of a person.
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
		return 'saved_views';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'         => 'int',
			'user_id'    => 'int',
			'screen'     => 'text',
			'name'       => 'text',
			'filters'    => 'json',
			'is_shared'  => 'bool',
			'created_at' => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				screen varchar(60) NOT NULL,
				name varchar(100) NOT NULL,
				filters text NOT NULL,
				is_shared tinyint(1) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_screen (user_id,screen),
				KEY shared_screen (screen,is_shared)';
	}
}
