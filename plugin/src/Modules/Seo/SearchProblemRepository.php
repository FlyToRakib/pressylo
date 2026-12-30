<?php
/**
 * Problems that the nightly check has found.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each article and question.
 */
final class SearchProblemRepository extends Repository {

	/**
	 * Saves what is wrong with an article now.
	 *
	 * @param int          $article_id The article.
	 * @param list<string> $keys       Questions that found something.
	 */
	public function save( int $article_id, array $keys ): void {
		$table = $this->get_full_table_name();
		$old   = array_column( $this->database->select_rows( 'SELECT check_key FROM %i WHERE article_id = %d', array( $table, $article_id ) ), 'check_key' );
		$gone  = array_values( array_diff( $old, $keys ) );
		if ( $gone ) {
			$this->database->execute( 'DELETE FROM %i WHERE article_id = %d AND check_key IN ( ' . Database::list_placeholders( count( $gone ), '%s' ) . ' )', array( $table, $article_id, ...$gone ) );
		}
		foreach ( array_diff( $keys, $old ) as $key ) {
			$this->database->execute( 'INSERT IGNORE INTO %i ( article_id, check_key, found_at ) VALUES ( %d, %s, %s )', array( $table, $article_id, $key, gmdate( 'Y-m-d H:i:s' ) ) );
		}
	}

	/**
	 * How many articles have each problem.
	 *
	 * @return array<string, int> By question.
	 */
	public function count_all(): array {
		$counts = array();
		foreach ( $this->database->select_rows( 'SELECT check_key, COUNT(*) AS number FROM %i GROUP BY check_key', array( $this->get_full_table_name() ) ) as $row ) {
			$counts[ (string) $row['check_key'] ] = (int) $row['number'];
		}
		return $counts;
	}

	/**
	 * Public articles that were changed after a moment, the oldest change first.
	 *
	 * @param string $moment In UTC.
	 * @param int    $after  With the same moment: only larger numbers.
	 * @param int    $limit  Most of them.
	 * @return list<array{id: int, updated_at: string}>
	 */
	public function find_changed( string $moment, int $after, int $limit ): array {
		return self::read_ids( $this->database->select_rows( "SELECT id, updated_at FROM %i WHERE ( updated_at > %s OR ( updated_at = %s AND id > %d ) ) AND post_status = 'publish' ORDER BY updated_at, id LIMIT %d", array( $this->database->get_table( 'article_details' ), $moment, $moment, $after, $limit ) ) );
	}

	/**
	 * Public articles before a number, the newest first.
	 *
	 * @param int $before The number.
	 * @param int $limit  Most of them.
	 * @return list<array{id: int, updated_at: string}>
	 */
	public function find_before( int $before, int $limit ): array {
		return self::read_ids( $this->database->select_rows( "SELECT id, updated_at FROM %i WHERE id < %d AND post_status = 'publish' ORDER BY id DESC LIMIT %d", array( $this->database->get_table( 'article_details' ), $before, $limit ) ) );
	}

	/**
	 * An article is no longer public.
	 *
	 * @param int $article_id The article.
	 */
	public function forget( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Filters.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'check' => 'check_key' );
	}

	/**
	 * Orders.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'article' => 'article_id' );
	}

	/**
	 * Right kinds of values.
	 *
	 * @param list<array<string, string|null>> $rows Rows.
	 * @return list<array{id: int, updated_at: string}>
	 */
	private static function read_ids( array $rows ): array {
		return array_map(
			static fn( array $row ): array => array(
				'id'         => (int) $row['id'],
				'updated_at' => (string) $row['updated_at'],
			),
			$rows
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'search_problems';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'         => 'int',
			'article_id' => 'int',
			'check_key'  => 'text',
			'found_at'   => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				check_key varchar(60) NOT NULL,
				found_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_check (article_id,check_key),
				KEY check_article (check_key,article_id)';
	}
}
