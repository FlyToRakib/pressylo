<?php
/**
 * What colleagues say about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readers never see them.
 */
final class EditorialCommentRepository extends Repository {

	/**
	 * Comments of an article, the oldest first.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $article_id ): array {
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d ORDER BY id DESC LIMIT 500', array( $this->get_full_table_name(), $article_id ) );
		return array_reverse( array_map( $this->convert_row( ... ), $rows ) );
	}

	/**
	 * How many talks are not finished.
	 *
	 * @param int $article_id The article.
	 */
	public function count_open( int $article_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE article_id = %d AND parent_id = 0 AND resolved_at IS NULL', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * An article was deleted.
	 *
	 * @param int $article_id The article.
	 */
	public function forget( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'editorial_comments';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'article_id'    => 'int',
			'parent_id'     => 'int',
			'quote'         => 'text',
			'body'          => 'text',
			'mentioned_ids' => 'json',
			'resolved_at'   => 'text',
			'resolved_by'   => 'int',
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
				article_id bigint(20) unsigned NOT NULL,
				parent_id bigint(20) unsigned NOT NULL,
				quote varchar(500) NOT NULL,
				body text NOT NULL,
				mentioned_ids text NOT NULL,
				resolved_at datetime NULL,
				resolved_by bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,id)';
	}
}
