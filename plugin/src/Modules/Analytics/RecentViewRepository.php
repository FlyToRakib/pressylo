<?php
/**
 * Views of the last day, in steps of five minutes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For "now" and for the most read of the hour and the day. Older ones are deleted.
 */
final class RecentViewRepository extends Repository {

	/**
	 * Adds numbers.
	 *
	 * @param list<array{viewed_at: string, article_id: int, view_count: int}> $rows Each combination once.
	 */
	public function add( array $rows ): void {
		foreach ( array_chunk( $rows, 300 ) as $part ) {
			$values = array();
			foreach ( $part as $row ) {
				array_push( $values, $row['viewed_at'], $row['article_id'], $row['view_count'] );
			}
			$this->database->execute( 'INSERT INTO %i ( viewed_at, article_id, view_count ) VALUES ' . implode( ', ', array_fill( 0, count( $part ), '( %s, %d, %d )' ) ) . ' ON DUPLICATE KEY UPDATE view_count = view_count + VALUES( view_count )', array( $this->get_full_table_name(), ...$values ) );
		}
	}

	/**
	 * Views since a moment.
	 *
	 * @param string      $moment In UTC.
	 * @param AccessScope $scope  What the person may see.
	 */
	public function count_since( string $moment, AccessScope $scope ): int {
		$conditions = array( 's.viewed_at >= %s' );
		$values     = array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $moment );
		ReportScope::add( $scope, $conditions, $values );
		return (int) $this->database->select_value( 'SELECT SUM(s.view_count) FROM %i s LEFT JOIN %i d ON d.id = s.article_id WHERE ' . implode( ' AND ', $conditions ), $values );
	}

	/**
	 * Public articles with the most views since a moment.
	 *
	 * @param string    $moment      In UTC.
	 * @param list<int> $section_ids Only in these. Empty is everywhere.
	 * @param int       $limit       Most of them.
	 * @return array<int, int> Views by article.
	 */
	public function find_most_read( string $moment, array $section_ids, int $limit ): array {
		return MostRead::to_counts( $this->database->select_rows( 'SELECT s.article_id, SUM(s.view_count) AS views FROM %i s JOIN %i d ON d.id = s.article_id WHERE s.viewed_at >= %s AND ' . MostRead::PUBLIC_ONLY . MostRead::limit_sections( $section_ids ) . ' GROUP BY s.article_id ORDER BY views DESC, s.article_id DESC LIMIT %d', array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $moment, ...$section_ids, ...array( $limit ) ) ) );
	}

	/**
	 * Removes what is no longer needed.
	 *
	 * @param string $moment In UTC.
	 */
	public function forget_before( string $moment ): void {
		$this->database->execute( 'DELETE FROM %i WHERE viewed_at < %s', array( $this->get_full_table_name(), $moment ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'recent_views';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'viewed_at'  => 'text',
			'article_id' => 'int',
			'view_count' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				viewed_at datetime NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				view_count int(10) unsigned NOT NULL,
				PRIMARY KEY  (viewed_at,article_id)';
	}
}
