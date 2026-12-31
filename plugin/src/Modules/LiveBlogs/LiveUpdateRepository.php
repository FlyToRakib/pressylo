<?php
/**
 * Entries of live blogs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest comes first, pinned ones above all.
 */
final class LiveUpdateRepository extends Repository {

	/**
	 * Entries as readers see them: pinned ones first, then the newest.
	 *
	 * @param int $article_id The article.
	 * @param int $limit      Most of them.
	 * @param int $offset     How many are left out.
	 * @return list<array<string, mixed>>
	 */
	public function find_newest( int $article_id, int $limit, int $offset = 0 ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d AND deleted_at IS NULL ORDER BY is_pinned DESC, published_at DESC, id DESC LIMIT %d OFFSET %d', array( $this->get_full_table_name(), $article_id, $limit, $offset ) ) );
	}

	/**
	 * The newest key moments.
	 *
	 * @param int $article_id The article.
	 * @param int $limit      Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_key_moments( int $article_id, int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d AND deleted_at IS NULL AND is_key_moment = 1 ORDER BY published_at DESC, id DESC LIMIT %d', array( $this->get_full_table_name(), $article_id, $limit ) ) );
	}

	/**
	 * Ids of all entries in the order of find_newest().
	 *
	 * @param int $article_id The article.
	 * @return list<int>
	 */
	public function find_order( int $article_id ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT id FROM %i WHERE article_id = %d AND deleted_at IS NULL ORDER BY is_pinned DESC, published_at DESC, id DESC', array( $this->get_full_table_name(), $article_id ) ), 'id' ) );
	}

	/**
	 * How many entries there are.
	 *
	 * @param int $article_id The article.
	 */
	public function count_for_article( int $article_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE article_id = %d AND deleted_at IS NULL', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * What the list can be filtered by.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'article_id'    => 'article_id',
			'is_key_moment' => 'is_key_moment',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'published' => 'published_at' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'live_updates';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'article_id'        => 'int',
			'headline'          => 'text',
			'body'              => 'text',
			'image_id'          => 'int',
			'video_url'         => 'text',
			'author_profile_id' => 'int',
			'is_key_moment'     => 'bool',
			'is_pinned'         => 'bool',
			'published_at'      => 'text',
			'deleted_at'        => 'text',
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
				article_id bigint(20) unsigned NOT NULL,
				headline varchar(255) NOT NULL,
				body longtext NOT NULL,
				image_id bigint(20) unsigned NOT NULL,
				video_url varchar(500) NOT NULL,
				author_profile_id bigint(20) unsigned NOT NULL,
				is_key_moment tinyint(1) NOT NULL,
				is_pinned tinyint(1) NOT NULL,
				published_at datetime NOT NULL,
				deleted_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,published_at,id)';
	}
}
