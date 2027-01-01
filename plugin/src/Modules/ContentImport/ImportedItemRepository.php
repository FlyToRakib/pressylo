<?php
/**
 * What came from other places.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\ArticleScopeFilter;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each message. The same number of a source never makes a second one.
 */
final class ImportedItemRepository extends Repository {

	/**
	 * Every change counts the version up, and so does every try.
	 */
	private const MOST_VERSIONS = 4;

	/**
	 * An item by the number of its source.
	 *
	 * @param int    $source_id The source.
	 * @param string $hash      Hash of its number.
	 * @return array<string, mixed>|null
	 */
	public function find_by_hash( int $source_id, string $hash ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE source_id = %d AND item_hash = %s', array( $this->get_full_table_name(), $source_id, $hash ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Which numbers of a source are known.
	 *
	 * @param int          $source_id The source.
	 * @param list<string> $hashes    Hashes of numbers.
	 * @return array<int|string, int> By hash.
	 */
	public function find_known( int $source_id, array $hashes ): array {
		if ( ! $hashes ) {
			return array();
		}
		$rows = $this->database->select_rows( 'SELECT id, item_hash FROM %i WHERE source_id = %d AND item_hash IN (' . Database::list_placeholders( count( $hashes ), '%s' ) . ')', array( $this->get_full_table_name(), $source_id, ...$hashes ) );
		return array_map( intval( ... ), array_column( $rows, 'id', 'item_hash' ) );
	}

	/**
	 * Adds an item, unless the same one came a moment ago.
	 *
	 * @param array<string, mixed> $record  The item.
	 * @param int                  $user_id Who sent it.
	 * @return int Its id. 0 when it was there already.
	 */
	public function add( array $record, int $user_id ): int {
		$now    = gmdate( 'Y-m-d H:i:s' );
		$record = $this->convert_values(
			$record + array(
				'created_at'   => $now,
				'created_by'   => $user_id,
				'updated_at'   => $now,
				'lock_version' => 1,
			)
		);
		$added  = $this->database->execute(
			'INSERT IGNORE INTO %i (' . Database::list_placeholders( count( $record ), '%i' ) . ') VALUES (' . Database::list_placeholders( count( $record ), '%s' ) . ')',
			array( $this->get_full_table_name(), ...array_keys( $record ), ...array_map( strval( ... ), array_values( $record ) ) )
		);
		return $added ? (int) $this->database->select_value( 'SELECT id FROM %i WHERE source_id = %d AND item_hash = %s', array( $this->get_full_table_name(), $record['source_id'], $record['item_hash'] ) ) : 0;
	}

	/**
	 * Takes the oldest item that nobody works on.
	 *
	 * @return array<string, mixed>|null
	 */
	public function take_next(): ?array {
		$row = $this->database->select_row( "SELECT * FROM %i WHERE status = 'received' ORDER BY id LIMIT 1", array( $this->get_full_table_name() ) );
		if ( ! $row ) {
			return null;
		}
		$item  = $this->convert_row( $row );
		$taken = $this->database->execute( "UPDATE %i SET status = 'working', updated_at = %s, lock_version = lock_version + 1 WHERE id = %d AND status = 'received'", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $item['id'] ) );
		return 1 === $taken ? array(
			'status'       => 'working',
			'lock_version' => $item['lock_version'] + 1,
		) + $item : $this->take_next();
	}

	/**
	 * Frees items whose process was stopped by the server. An item that stopped it
	 * again and again waits for a person instead.
	 *
	 * @return int How many.
	 */
	public function free_lost(): int {
		$before = gmdate( 'Y-m-d H:i:s', time() - 15 * MINUTE_IN_SECONDS );
		$this->database->execute( "UPDATE %i SET status = 'waiting', wait_reason = %s WHERE status = 'working' AND updated_at < %s AND lock_version >= %d", array( $this->get_full_table_name(), __( 'The server stopped every time while it worked on this item. Its picture may be too large.', 'pressylo' ), $before, self::MOST_VERSIONS ) );
		return $this->database->execute( "UPDATE %i SET status = 'received' WHERE status = 'working' AND updated_at < %s", array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Whether anything waits for the background.
	 */
	public function has_received(): bool {
		return null !== $this->database->select_value( "SELECT id FROM %i WHERE status = 'received' LIMIT 1", array( $this->get_full_table_name() ) );
	}

	/**
	 * How many of a source were published or received since a moment.
	 *
	 * @param int    $source_id The source.
	 * @param string $column    "published_at" or "created_at".
	 * @param int    $seconds   How far back.
	 */
	public function count_since( int $source_id, string $column, int $seconds ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE source_id = %d AND %i >= %s', array( $this->get_full_table_name(), $source_id, $column, gmdate( 'Y-m-d H:i:s', time() - $seconds ) ) );
	}

	/**
	 * Whether another item from the same address is published already.
	 *
	 * @param string $url_hash Hash of the address.
	 * @param int    $except   This item.
	 */
	public function is_address_published( string $url_hash, int $except ): bool {
		return '' !== $url_hash && null !== $this->database->select_value( "SELECT id FROM %i WHERE url_hash = %s AND status = 'published' AND id <> %d LIMIT 1", array( $this->get_full_table_name(), $url_hash, $except ) );
	}

	/**
	 * Headlines of the last two days.
	 *
	 * @param int $except This article is left out.
	 * @return list<string>
	 */
	public function find_new_headlines( int $except ): array {
		global $wpdb;
		$rows = $this->database->select_rows(
			"SELECT p.post_title FROM %i d INNER JOIN %i p ON p.ID = d.id WHERE d.post_status = 'publish' AND d.published_at >= %s AND d.id <> %d ORDER BY d.published_at DESC LIMIT 500",
			array( $this->database->get_table( 'article_details' ), $wpdb->posts, gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ), $except )
		);
		return array_map( strval( ... ), array_column( $rows, 'post_title' ) );
	}

	/**
	 * The item of an article.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null
	 */
	public function find_by_article( int $article_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * An article was published, by whoever.
	 *
	 * @param int $article_id The article.
	 */
	public function mark_published( int $article_id ): void {
		$this->database->execute( "UPDATE %i SET status = 'published', wait_reason = '', updated_at = %s, lock_version = lock_version + 1 WHERE article_id = %d AND status IN ('waiting','draft','idea','writing')", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $article_id ) );
	}

	/**
	 * How many items of each source wait.
	 *
	 * @return array<int|string, int> By source.
	 */
	public function count_waiting(): array {
		$rows = $this->database->select_rows( "SELECT source_id, COUNT(*) AS number FROM %i WHERE status = 'waiting' GROUP BY source_id", array( $this->get_full_table_name() ) );
		return array_map( intval( ... ), array_column( $rows, 'number', 'source_id' ) );
	}

	/**
	 * Remembers that a source still has these, so they are not forgotten and come again.
	 *
	 * @param int          $source_id The source.
	 * @param list<string> $hashes    Hashes of numbers.
	 */
	public function mark_seen( int $source_id, array $hashes ): void {
		if ( $hashes ) {
			$this->database->execute( "UPDATE %i SET updated_at = %s WHERE source_id = %d AND updated_at < %s AND status <> 'working' AND item_hash IN (" . Database::list_placeholders( count( $hashes ), '%s' ) . ')', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $source_id, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ), ...$hashes ) );
		}
	}

	/**
	 * How many are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s AND updated_at < %s', array( $this->get_full_table_name(), $before, $before ) );
	}

	/**
	 * Deletes old ones.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s AND updated_at < %s ORDER BY created_at LIMIT %d', array( $this->get_full_table_name(), $before, $before, $most ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'source_id' => 'source_id',
			'status'    => 'status',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'id' => 'id' );
	}

	/**
	 * The article decides who sees it. What is no article yet has no section, so
	 * everybody sees it who may publish somewhere.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string[]    $choices Conditions so far.
	 * @param list<mixed> $values  Values so far.
	 */
	protected function add_special_scope( AccessScope $scope, array &$choices, array &$values ): void {
		if ( ! $scope->is_empty() ) {
			$choices[] = 'article_id = 0';
			ArticleScopeFilter::add( $scope, $this->database->get_table( 'article_details' ), $choices, $values );
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'imported_items';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'source_id'       => 'int',
			'item_hash'       => 'text',
			'title'           => 'text',
			'original_url'    => 'text',
			'url_hash'        => 'text',
			'payload'         => 'json',
			'article_id'      => 'int',
			'article_version' => 'int',
			'status'          => 'text',
			'wait_reason'     => 'text',
			'published_at'    => 'text',
			'created_at'      => 'text',
			'created_by'      => 'int',
			'updated_at'      => 'text',
			'lock_version'    => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				source_id bigint(20) unsigned NOT NULL,
				item_hash char(64) NOT NULL,
				title varchar(300) NOT NULL,
				original_url varchar(1000) NOT NULL,
				url_hash char(64) NOT NULL,
				payload longtext NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				article_version int(10) unsigned NOT NULL,
				status varchar(12) NOT NULL,
				wait_reason varchar(500) NOT NULL,
				published_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY source_item (source_id,item_hash),
				KEY status_id (status,id),
				KEY source_published (source_id,published_at),
				KEY source_created (source_id,created_at),
				KEY article_id (article_id),
				KEY url_hash (url_hash),
				KEY created_at (created_at)';
	}
}
