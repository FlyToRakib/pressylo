<?php
/**
 * Articles that readers have saved.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each person and article.
 */
final class SavedArticleRepository {

	private const TABLE = 'saved_articles';

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Saves an article.
	 *
	 * @param int $user_id    WordPress user.
	 * @param int $article_id The article.
	 */
	public function add( int $user_id, int $article_id ): void {
		$this->database->execute( 'INSERT IGNORE INTO %i (user_id, article_id, created_at) VALUES (%d, %d, %s)', array( $this->get_table(), $user_id, $article_id, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Takes one away.
	 *
	 * @param int $user_id    WordPress user.
	 * @param int $article_id The article.
	 */
	public function remove( int $user_id, int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND article_id = %d', array( $this->get_table(), $user_id, $article_id ) );
	}

	/**
	 * Articles of a person, the last saved first.
	 *
	 * @param int $user_id WordPress user.
	 * @param int $limit   Most of them.
	 * @param int $offset  How many are left out.
	 * @return list<int>
	 */
	public function find_for( int $user_id, int $limit, int $offset = 0 ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT article_id FROM %i WHERE user_id = %d ORDER BY created_at DESC, article_id DESC LIMIT %d OFFSET %d', array( $this->get_table(), $user_id, $limit, $offset ) ), 'article_id' ) );
	}

	/**
	 * Those of some articles that a person has saved.
	 *
	 * @param int       $user_id     WordPress user.
	 * @param list<int> $article_ids Articles.
	 * @return list<int>
	 */
	public function keep_saved( int $user_id, array $article_ids ): array {
		return $article_ids ? array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT article_id FROM %i WHERE user_id = %d AND article_id IN (' . Database::list_placeholders( count( $article_ids ) ) . ')', array( $this->get_table(), $user_id, ...$article_ids ) ), 'article_id' ) ) : array();
	}

	/**
	 * How many a person has.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function count_for( int $user_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Forgets a person or an article that is gone.
	 *
	 * @param string $column "user_id" or "article_id".
	 * @param int    $id     Its number.
	 */
	public function forget( string $column, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE %i = %d', array( $this->get_table(), $column, $id ) );
	}

	/**
	 * Its full name.
	 */
	private function get_table(): string {
		return $this->database->get_table( self::TABLE );
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				user_id bigint(20) unsigned NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (user_id,article_id),
				KEY user_created (user_id,created_at),
				KEY article_id (article_id)';
	}
}
