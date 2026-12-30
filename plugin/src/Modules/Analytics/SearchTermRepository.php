<?php
/**
 * What readers look for on the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without knowing who. A term is shown only when it was searched several times, because people sometimes type names.
 */
final class SearchTermRepository extends Repository {

	private const FEWEST = 3;

	/**
	 * Adds numbers.
	 *
	 * @param list<array{stat_on: string, term: string, search_count: int}> $rows Each combination once.
	 */
	public function add( array $rows ): void {
		foreach ( array_chunk( $rows, 300 ) as $part ) {
			$values = array();
			foreach ( $part as $row ) {
				array_push( $values, $row['stat_on'], $row['term'], $row['search_count'] );
			}
			$this->database->execute( 'INSERT INTO %i ( stat_on, term, search_count ) VALUES ' . implode( ', ', array_fill( 0, count( $part ), '( %s, %s, %d )' ) ) . ' ON DUPLICATE KEY UPDATE search_count = search_count + VALUES( search_count )', array( $this->get_full_table_name(), ...$values ) );
		}
	}

	/**
	 * What was searched most.
	 *
	 * @param string $from  First day.
	 * @param string $until Last day.
	 * @param int    $limit Most of them.
	 * @return list<array{term: string, searches: int}>
	 */
	public function find_most( string $from, string $until, int $limit ): array {
		return array_map(
			static fn( array $row ): array => array(
				'term'     => (string) $row['term'],
				'searches' => (int) $row['searches'],
			),
			$this->database->select_rows( 'SELECT term, SUM(search_count) AS searches FROM %i WHERE stat_on BETWEEN %s AND %s GROUP BY term HAVING searches >= %d ORDER BY searches DESC, term LIMIT %d', array( $this->get_full_table_name(), $from, $until, self::FEWEST, $limit ) )
		);
	}

	/**
	 * How many are older than a moment.
	 *
	 * @param string $moment In UTC.
	 */
	public function count_older( string $moment ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE stat_on < %s', array( $this->get_full_table_name(), substr( $moment, 0, 10 ) ) );
	}

	/**
	 * Removes old ones.
	 *
	 * @param string $moment In UTC.
	 * @param int    $limit  Most of them.
	 * @return int How many.
	 */
	public function delete_older( string $moment, int $limit ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE stat_on < %s LIMIT %d', array( $this->get_full_table_name(), substr( $moment, 0, 10 ), $limit ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'search_terms';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'stat_on'      => 'text',
			'term'         => 'text',
			'search_count' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				stat_on date NOT NULL,
				term varchar(100) NOT NULL,
				search_count int(10) unsigned NOT NULL,
				PRIMARY KEY  (stat_on,term)';
	}
}
