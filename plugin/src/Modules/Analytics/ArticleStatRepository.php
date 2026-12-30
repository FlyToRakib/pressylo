<?php
/**
 * Readers of each article and day.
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
 * Article 0 stands for all other pages.
 */
final class ArticleStatRepository extends Repository {

	/**
	 * What can be put together.
	 */
	public const PARTS = array(
		'day'     => 's.stat_on',
		'article' => 's.article_id',
		'section' => 'd.main_section_id',
		'author'  => 'd.author_id',
		'format'  => 'd.story_format',
	);

	private const SUMS = 'SUM(s.view_count) AS views, SUM(s.visit_count) AS visits, SUM(s.read_seconds) AS seconds, SUM(s.scroll_sum) AS depth, SUM(s.phone_count) AS phones';

	/**
	 * Adds numbers.
	 *
	 * @param list<array{stat_on: string, article_id: int, view_count: int, visit_count: int, read_seconds: int, scroll_sum: int, phone_count: int}> $rows Each combination once.
	 */
	public function add( array $rows ): void {
		foreach ( array_chunk( $rows, 200 ) as $part ) {
			$values = array();
			foreach ( $part as $row ) {
				array_push( $values, $row['stat_on'], $row['article_id'], $row['view_count'], $row['visit_count'], $row['read_seconds'], $row['scroll_sum'], $row['phone_count'] );
			}
			$this->database->execute(
				'INSERT INTO %i ( stat_on, article_id, view_count, visit_count, read_seconds, scroll_sum, phone_count ) VALUES ' . implode( ', ', array_fill( 0, count( $part ), '( %s, %d, %d, %d, %d, %d, %d )' ) ) . ' ON DUPLICATE KEY UPDATE view_count = view_count + VALUES( view_count ), visit_count = visit_count + VALUES( visit_count ), read_seconds = read_seconds + VALUES( read_seconds ), scroll_sum = scroll_sum + VALUES( scroll_sum ), phone_count = phone_count + VALUES( phone_count )',
				array( $this->get_full_table_name(), ...$values )
			);
		}
	}

	/**
	 * Numbers of a time, put together by day, article, section, author or format.
	 *
	 * @param string      $part       One of PARTS.
	 * @param string      $from       First day.
	 * @param string      $until      Last day.
	 * @param AccessScope $scope      What the person may see.
	 * @param int         $article_id Only this one. 0 is everything.
	 * @param int         $limit      Most lines. Those with the most views, except for days.
	 * @return list<array{key: string, views: int, visits: int, seconds: int, depth: int, phones: int}>
	 */
	public function sum( string $part, string $from, string $until, AccessScope $scope, int $article_id = 0, int $limit = 400 ): array {
		$column     = self::PARTS[ $part ];
		$conditions = array( 's.stat_on BETWEEN %s AND %s' );
		$values     = array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $from, $until );
		if ( $article_id ) {
			$conditions[] = 's.article_id = %d';
			$values[]     = $article_id;
		} elseif ( 'day' !== $part ) {
			$conditions[] = 's.article_id > 0';
		}
		ReportScope::add( $scope, $conditions, $values );
		$order = 'day' === $part ? 'part' : 'views DESC, part';
		return array_map(
			static fn( array $row ): array => array(
				'key'     => (string) $row['part'],
				'views'   => (int) $row['views'],
				'visits'  => (int) $row['visits'],
				'seconds' => (int) $row['seconds'],
				'depth'   => (int) $row['depth'],
				'phones'  => (int) $row['phones'],
			),
			$this->database->select_rows( "SELECT {$column} AS part, " . self::SUMS . ' FROM %i s LEFT JOIN %i d ON d.id = s.article_id WHERE ' . implode( ' AND ', $conditions ) . " GROUP BY part ORDER BY {$order} LIMIT %d", array( ...$values, $limit ) )
		);
	}

	/**
	 * Public articles with the most views since a day.
	 *
	 * @param string    $from        First day.
	 * @param list<int> $section_ids Only in these. Empty is everywhere.
	 * @param int       $limit       Most of them.
	 * @return array<int, int> Views by article.
	 */
	public function find_most_read( string $from, array $section_ids, int $limit ): array {
		return MostRead::to_counts( $this->database->select_rows( 'SELECT s.article_id, SUM(s.view_count) AS views FROM %i s JOIN %i d ON d.id = s.article_id WHERE s.stat_on >= %s AND ' . MostRead::PUBLIC_ONLY . MostRead::limit_sections( $section_ids ) . ' GROUP BY s.article_id ORDER BY views DESC, s.article_id DESC LIMIT %d', array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $from, ...$section_ids, ...array( $limit ) ) ) );
	}

	/**
	 * The oldest day before a day.
	 *
	 * @param string $day The day.
	 */
	public function find_oldest( string $day ): ?string {
		$oldest = $this->database->select_value( 'SELECT MIN( stat_on ) FROM %i WHERE stat_on >= %s', array( $this->get_full_table_name(), $day ) );
		return null === $oldest ? null : (string) $oldest;
	}

	/**
	 * Makes one row of all days of a month.
	 *
	 * @param string $first First day of the month.
	 * @param string $last  Last day of the month.
	 */
	public function join_month( string $first, string $last ): void {
		$table = $this->get_full_table_name();
		$this->database->execute(
			'INSERT INTO %i ( stat_on, article_id, view_count, visit_count, read_seconds, scroll_sum, phone_count ) SELECT * FROM ( SELECT %s AS a, article_id AS b, SUM(view_count) AS c, SUM(visit_count) AS e, SUM(read_seconds) AS f, SUM(scroll_sum) AS g, SUM(phone_count) AS h FROM %i WHERE stat_on > %s AND stat_on <= %s GROUP BY article_id ) old ON DUPLICATE KEY UPDATE view_count = view_count + VALUES( view_count ), visit_count = visit_count + VALUES( visit_count ), read_seconds = read_seconds + VALUES( read_seconds ), scroll_sum = scroll_sum + VALUES( scroll_sum ), phone_count = phone_count + VALUES( phone_count )',
			array( $table, $first, $table, $first, $last )
		);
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
		return 'article_daily_stats';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'stat_on'      => 'text',
			'article_id'   => 'int',
			'view_count'   => 'int',
			'visit_count'  => 'int',
			'read_seconds' => 'int',
			'scroll_sum'   => 'int',
			'phone_count'  => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				stat_on date NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				view_count int(10) unsigned NOT NULL,
				visit_count int(10) unsigned NOT NULL,
				read_seconds bigint(20) unsigned NOT NULL,
				scroll_sum bigint(20) unsigned NOT NULL,
				phone_count int(10) unsigned NOT NULL,
				PRIMARY KEY  (stat_on,article_id),
				KEY article_id (article_id,stat_on)';
	}
}
