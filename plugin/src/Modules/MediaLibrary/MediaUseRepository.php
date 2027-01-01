<?php
/**
 * Which article shows which file.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filled when an article is saved.
 */
final class MediaUseRepository extends Repository {

	/**
	 * Replaces what an article shows.
	 *
	 * @param int       $article_id     The article.
	 * @param list<int> $attachment_ids Files. Empty when the article is deleted.
	 */
	public function save( int $article_id, array $attachment_ids ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		if ( $attachment_ids ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array_map(
					static fn( int $attachment_id ): array => array(
						'attachment_id' => $attachment_id,
						'article_id'    => $article_id,
					),
					array_values( array_unique( $attachment_ids ) )
				)
			);
		}
	}

	/**
	 * Articles that show a file, the newest first.
	 *
	 * @param int $attachment_id The file.
	 * @param int $limit         Most articles.
	 * @param int $before_id     Only older ones. 0 for all.
	 * @return list<int>
	 */
	public function get_articles( int $attachment_id, int $limit, int $before_id = 0 ): array {
		$rows = $this->database->select_rows( 'SELECT article_id FROM %i WHERE attachment_id = %d AND ( %d = 0 OR article_id < %d ) ORDER BY article_id DESC LIMIT %d', array( $this->get_full_table_name(), $attachment_id, $before_id, $before_id, $limit ) );
		return array_map( intval( ... ), array_column( $rows, 'article_id' ) );
	}

	/**
	 * How many articles show a file.
	 *
	 * @param int $attachment_id The file.
	 */
	public function count_articles( int $attachment_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE attachment_id = %d', array( $this->get_full_table_name(), $attachment_id ) );
	}

	/**
	 * Pages, patterns and other texts besides articles that show a file. They are
	 * few, so nothing is kept about them.
	 *
	 * @param int          $attachment_id The file. 0 when only the paths count.
	 * @param list<string> $paths         Its paths in the folder for uploads, e.g. "2027/01/boat.jpg".
	 * @return list<int>
	 */
	public function find_elsewhere( int $attachment_id, array $paths ): array {
		global $wpdb;
		$kinds = "post_type NOT IN ( 'post', 'attachment', 'revision' ) AND post_status NOT IN ( 'trash', 'auto-draft' )";
		$found = $attachment_id ? $this->database->select_rows( "SELECT p.ID FROM %i m JOIN %i p ON p.ID = m.post_id WHERE m.meta_key = '_thumbnail_id' AND m.meta_value = %s AND {$kinds} LIMIT 20", array( $wpdb->postmeta, $wpdb->posts, (string) $attachment_id ) ) : array();
		foreach ( array_chunk( array_values( array_unique( array_filter( $paths ) ) ), 20 ) as $some ) {
			$likes = array_map( fn( string $path ): string => '%' . $this->database->escape_like( $path ) . '%', $some );
			array_push( $found, ...$this->database->select_rows( "SELECT ID FROM %i WHERE {$kinds} AND ( " . implode( ' OR ', array_fill( 0, count( $likes ), 'post_content LIKE %s' ) ) . ' ) LIMIT 200', array( $wpdb->posts, ...$likes ) ) );
		}
		return array_values( array_unique( array_map( intval( ... ), array_column( $found, 'ID' ) ) ) );
	}

	/**
	 * A file was deleted.
	 *
	 * @param int $attachment_id The file.
	 */
	public function forget( int $attachment_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE attachment_id = %d', array( $this->get_full_table_name(), $attachment_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'media_uses';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'attachment_id' => 'int',
			'article_id'    => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				attachment_id bigint(20) unsigned NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (attachment_id,article_id),
				KEY article_id (article_id)';
	}
}
