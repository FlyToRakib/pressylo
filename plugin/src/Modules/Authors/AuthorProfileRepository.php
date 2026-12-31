<?php
/**
 * People who write, also those without an account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A byline names a profile and not an account, so guests and agencies have one,
 * and an article keeps its author when an account is deleted.
 */
final class AuthorProfileRepository extends Repository {

	/**
	 * The profile of an account.
	 *
	 * @param int $user_id WordPress user.
	 * @return array<string, mixed>|null
	 */
	public function find_by_user( int $user_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE user_id = %d', array( $this->get_full_table_name(), $user_id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Whether an address is taken.
	 *
	 * @param string $slug      Address.
	 * @param int    $except_id Not by this profile.
	 */
	public function has_slug( string $slug, int $except_id = 0 ): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i WHERE slug = %s AND id <> %d', array( $this->get_full_table_name(), $slug, $except_id ) );
	}

	/**
	 * An account was deleted. The profile stays, because articles name it.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'UPDATE %i SET user_id = NULL WHERE user_id = %d', array( $this->get_full_table_name(), $user_id ) );
	}

	/**
	 * Removes profiles whose articles belong to another one now.
	 *
	 * @param int $id The profile.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * The profile with a certain address.
	 *
	 * @param string $slug Last part of the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_slug( string $slug ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE slug = %s', array( $this->get_full_table_name(), $slug ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Profiles that readers may see, by name.
	 *
	 * @param int $limit Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_public( int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE is_public = 1 ORDER BY display_name, id LIMIT %d', array( $this->get_full_table_name(), $limit ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'author_profiles';
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'ids'       => 'id',
			'user_id'   => 'user_id',
			'is_public' => 'is_public',
		);
	}

	/**
	 * Filters by the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'display_name' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'name' => 'display_name',
			'id'   => 'id',
		);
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
			'display_name' => 'text',
			'slug'         => 'text',
			'job_title'    => 'text',
			'biography'    => 'text',
			'expertise'    => 'text',
			'photo_id'     => 'int',
			'desk_id'      => 'int',
			'links'        => 'json',
			'is_public'    => 'bool',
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
				user_id bigint(20) unsigned NULL,
				display_name varchar(150) NOT NULL,
				slug varchar(150) NOT NULL,
				job_title varchar(150) NOT NULL,
				biography text NOT NULL,
				expertise varchar(500) NOT NULL,
				photo_id bigint(20) unsigned NOT NULL,
				desk_id bigint(20) unsigned NOT NULL DEFAULT 0,
				links text NOT NULL,
				is_public tinyint(1) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				UNIQUE KEY user_id (user_id),
				KEY display_name (display_name,id)';
	}
}
