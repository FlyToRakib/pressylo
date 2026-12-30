<?php
/**
 * Live blogs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One for each article in this format, once somebody has opened it.
 */
final class LiveBlogRepository extends Repository {

	/**
	 * Rows of this request.
	 *
	 * @var array<int, array<string, mixed>|null>
	 */
	private array $known = array();

	/**
	 * The live blog of an article.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null
	 */
	public function find_for_article( int $article_id ): ?array {
		if ( ! array_key_exists( $article_id, $this->known ) ) {
			$row                        = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
			$this->known[ $article_id ] = $row ? $this->convert_row( $row ) : null;
		}
		return $this->known[ $article_id ];
	}

	/**
	 * The live blog with this key.
	 *
	 * @param string $public_key From the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_key( string $public_key ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE public_key = %s', array( $this->get_full_table_name(), $public_key ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Changes one and counts the change, so browsers see that there is something new.
	 *
	 * @param int                  $article_id The article.
	 * @param array<string, mixed> $changes    New values.
	 */
	public function change( int $article_id, array $changes = array() ): void {
		if ( $changes ) {
			$this->database->update( $this->get_table_name(), $this->convert_values( $changes ), 'article_id = %d', array( $article_id ) );
		}
		$this->database->execute( 'UPDATE %i SET revision = revision + 1 WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		unset( $this->known[ $article_id ] );
	}

	/**
	 * The live blog of an article. A new one when there was none.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>
	 */
	public function find_or_create( int $article_id ): array {
		$row = $this->find_for_article( $article_id );
		if ( $row ) {
			return $row;
		}
		$this->insert(
			array(
				'article_id' => $article_id,
				'status'     => LiveBlogStatus::Upcoming->value,
				'public_key' => strtolower( wp_generate_password( 24, false ) ),
				'revision'   => 1,
			)
		);
		unset( $this->known[ $article_id ] );
		return $this->find_for_article( $article_id ) ?? array();
	}

	/**
	 * Which of these are running.
	 *
	 * @param list<int> $article_ids Articles.
	 * @return list<int> In their order.
	 */
	public function keep_running( array $article_ids ): array {
		if ( ! $article_ids ) {
			return array();
		}
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE article_id IN (' . Database::list_placeholders( count( $article_ids ) ) . ')', array( $this->get_full_table_name(), ...$article_ids ) );
		foreach ( $rows as $row ) {
			$this->known[ (int) $row['article_id'] ] = $this->convert_row( $row );
		}
		return array_values( array_filter( $article_ids, fn( int $id ): bool => LiveBlogStatus::Live->value === ( $this->known[ $id ]['status'] ?? '' ) ) );
	}

	/**
	 * An article was deleted.
	 *
	 * @param int $article_id The article.
	 */
	public function forget( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->database->get_table( 'live_updates' ), $article_id ) );
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		unset( $this->known[ $article_id ] );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'live_blogs';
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
			'status'     => 'text',
			'public_key' => 'text',
			'revision'   => 'int',
			'started_at' => 'text',
			'ended_at'   => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				status varchar(10) NOT NULL,
				public_key varchar(24) NOT NULL,
				revision int(10) unsigned NOT NULL,
				started_at datetime NULL,
				ended_at datetime NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_id (article_id),
				KEY public_key (public_key),
				KEY status (status,started_at)';
	}
}
