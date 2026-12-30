<?php
/**
 * Where readers of each article and day came from.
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
 * Only groups, no addresses.
 */
final class ReferrerStatRepository extends Repository {

	/**
	 * Adds numbers.
	 *
	 * @param list<array{stat_on: string, article_id: int, source: string, view_count: int}> $rows Each combination once.
	 */
	public function add( array $rows ): void {
		foreach ( array_chunk( $rows, 200 ) as $part ) {
			$values = array();
			foreach ( $part as $row ) {
				array_push( $values, $row['stat_on'], $row['article_id'], $row['source'], $row['view_count'] );
			}
			$this->database->execute( 'INSERT INTO %i ( stat_on, article_id, source, view_count ) VALUES ' . implode( ', ', array_fill( 0, count( $part ), '( %s, %d, %s, %d )' ) ) . ' ON DUPLICATE KEY UPDATE view_count = view_count + VALUES( view_count )', array( $this->get_full_table_name(), ...$values ) );
		}
	}

	/**
	 * Views by group.
	 *
	 * @param string      $from       First day.
	 * @param string      $until      Last day.
	 * @param AccessScope $scope      What the person may see.
	 * @param int         $article_id Only this one. 0 is everything.
	 * @return list<array{key: string, label: string, views: int}>
	 */
	public function sum( string $from, string $until, AccessScope $scope, int $article_id = 0 ): array {
		$conditions = array( 's.stat_on BETWEEN %s AND %s' );
		$values     = array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $from, $until );
		if ( $article_id ) {
			$conditions[] = 's.article_id = %d';
			$values[]     = $article_id;
		}
		ReportScope::add( $scope, $conditions, $values );
		return array_map(
			static fn( array $row ): array => array(
				'key'   => (string) $row['source'],
				'label' => VisitSource::tryFrom( (string) $row['source'] )?->get_label() ?? '',
				'views' => (int) $row['views'],
			),
			$this->database->select_rows( 'SELECT s.source, SUM(s.view_count) AS views FROM %i s LEFT JOIN %i d ON d.id = s.article_id WHERE ' . implode( ' AND ', $conditions ) . ' GROUP BY s.source ORDER BY views DESC', $values )
		);
	}

	/**
	 * Makes one row of all days of a month.
	 *
	 * @param string $first First day of the month.
	 * @param string $last  Last day of the month.
	 */
	public function join_month( string $first, string $last ): void {
		$table = $this->get_full_table_name();
		$this->database->execute( 'INSERT INTO %i ( stat_on, article_id, source, view_count ) SELECT * FROM ( SELECT %s AS a, article_id AS b, source AS c, SUM(view_count) AS e FROM %i WHERE stat_on > %s AND stat_on <= %s GROUP BY article_id, source ) old ON DUPLICATE KEY UPDATE view_count = view_count + VALUES( view_count )', array( $table, $first, $table, $first, $last ) );
		$this->database->execute( 'DELETE FROM %i WHERE stat_on > %s AND stat_on <= %s', array( $table, $first, $last ) );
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
		return 'referrer_daily_stats';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'stat_on'    => 'text',
			'article_id' => 'int',
			'source'     => 'text',
			'view_count' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				stat_on date NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				source varchar(20) NOT NULL,
				view_count int(10) unsigned NOT NULL,
				PRIMARY KEY  (stat_on,article_id,source),
				KEY article_id (article_id,stat_on)';
	}
}
