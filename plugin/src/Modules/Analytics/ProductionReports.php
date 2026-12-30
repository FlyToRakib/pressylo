<?php
/**
 * Numbers about the work of the newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use DateTimeImmutable;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Modules\Articles\CorrectionKind;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For planning. They do not concern readers and work without counting visits.
 */
final class ProductionReports {

	private const LINES = 50;

	/**
	 * What is needed.
	 *
	 * @param Database       $database The numbers.
	 * @param ModuleRegistry $modules  Whether there are assignments.
	 * @param DeskRepository $desks    Names of desks.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly ModuleRegistry $modules,
		private readonly DeskRepository $desks,
	) {
	}

	/**
	 * Schema of a report.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_fields(): array {
		$lines = InputFields::describe_list(
			array(
				'key'      => array( 'type' => 'string' ),
				'label'    => array( 'type' => 'string' ),
				'articles' => array( 'type' => 'integer' ),
				'words'    => array( 'type' => 'integer' ),
			)
		);
		return array(
			'articles'          => array( 'type' => 'integer' ),
			'words'             => array( 'type' => 'integer' ),
			'corrections'       => array( 'type' => 'integer' ),
			'retractions'       => array( 'type' => 'integer' ),
			'has_assignments'   => array( 'type' => 'boolean' ),
			'assigned'          => array( 'type' => 'integer' ),
			'average_minutes'   => array( 'type' => 'integer' ),
			'with_deadline'     => array( 'type' => 'integer' ),
			'late'              => array( 'type' => 'integer' ),
			'days'              => $lines,
			'sections'          => $lines,
			'desks'             => $lines,
			'people'            => $lines,
		);
	}

	/**
	 * What was published, and how long it took.
	 *
	 * @param string      $from       First day.
	 * @param string      $until      Last day.
	 * @param AccessScope $scope      What the person may see.
	 * @param bool        $has_people Whether numbers of colleagues may be shown.
	 * @return array<string, mixed>
	 */
	public function make( string $from, string $until, AccessScope $scope, bool $has_people ): array {
		$conditions = array( "d.post_status = 'publish'", 'd.published_at BETWEEN %s AND %s' );
		$values     = array( get_gmt_from_date( "{$from} 00:00:00" ), get_gmt_from_date( "{$until} 23:59:59" ) );
		ReportScope::add( $scope, $conditions, $values );
		$where = implode( ' AND ', $conditions );
		$shift = wp_timezone()->getOffset( new DateTimeImmutable( "{$from} 12:00:00" ) );
		$days  = $this->count_by( "DATE( DATE_ADD( d.published_at, INTERVAL {$shift} SECOND ) )", 'part', $where, $values );
		$desks = $this->count_by( 'd.desk_id', 'articles DESC, part', $where, $values );
		$names = array_column( $this->desks->get_all(), 'name', 'id' );
		return array(
			'articles' => array_sum( array_column( $days, 'articles' ) ),
			'words'    => array_sum( array_column( $days, 'words' ) ),
			...$this->count_corrections( $from, $until, $scope ),
			...$this->read_assignments( $where, $values ),
			'days'     => $days,
			'sections' => AudienceReports::add_labels( $this->count_by( 'd.main_section_id', 'articles DESC, part', $where, $values ), 'section' ),
			'desks'    => array_map( static fn( array $line ): array => array( 'label' => $names[ (int) $line['key'] ] ?? __( 'Without desk', 'pressylo' ) ) + $line, $desks ),
			'people'   => $has_people ? AudienceReports::add_labels( $this->count_by( 'd.author_id', 'articles DESC, part', $where, $values ), 'author' ) : array(),
		);
	}

	/**
	 * Published articles in parts.
	 *
	 * @param string      $part   Column.
	 * @param string      $order  Order.
	 * @param string      $where  Conditions.
	 * @param list<mixed> $values Their values.
	 * @return list<array{key: string, label: string, articles: int, words: int}>
	 */
	private function count_by( string $part, string $order, string $where, array $values ): array {
		return array_map(
			static fn( array $row ): array => array(
				'key'      => (string) $row['part'],
				'label'    => '',
				'articles' => (int) $row['articles'],
				'words'    => (int) $row['words'],
			),
			$this->database->select_rows( "SELECT {$part} AS part, COUNT(*) AS articles, SUM(d.word_count) AS words FROM %i d WHERE {$where} GROUP BY part ORDER BY {$order} LIMIT %d", array( $this->database->get_table( 'article_details' ), ...$values, ...array( 'part' === $order ? 400 : self::LINES ) ) )
		);
	}

	/**
	 * Mistakes that were corrected in this time.
	 *
	 * @param string      $from  First day.
	 * @param string      $until Last day.
	 * @param AccessScope $scope What the person may see.
	 * @return array{corrections: int, retractions: int}
	 */
	private function count_corrections( string $from, string $until, AccessScope $scope ): array {
		$conditions = array( 'c.published_at BETWEEN %s AND %s' );
		$values     = array( $this->database->get_table( 'corrections' ), $this->database->get_table( 'article_details' ), get_gmt_from_date( "{$from} 00:00:00" ), get_gmt_from_date( "{$until} 23:59:59" ) );
		ReportScope::add( $scope, $conditions, $values );
		$counts = array_column( $this->database->select_rows( 'SELECT c.correction_type, COUNT(*) AS number FROM %i c JOIN %i d ON d.id = c.article_id WHERE ' . implode( ' AND ', $conditions ) . ' GROUP BY c.correction_type', $values ), 'number', 'correction_type' );
		return array(
			'corrections' => (int) ( $counts[ CorrectionKind::Correction->value ] ?? 0 ),
			'retractions' => (int) ( $counts[ CorrectionKind::Retraction->value ] ?? 0 ),
		);
	}

	/**
	 * How long it took from the assignment to the article, and what came late.
	 *
	 * @param string      $where  Conditions for the articles.
	 * @param list<mixed> $values Their values.
	 * @return array{has_assignments: bool, assigned: int, average_minutes: int, with_deadline: int, late: int}
	 */
	private function read_assignments( string $where, array $values ): array {
		$has_them = isset( $this->modules->get_enabled()['assignments'] );
		$row      = $has_them ? $this->database->select_row( "SELECT COUNT(*) AS assigned, AVG( TIMESTAMPDIFF( MINUTE, a.created_at, d.published_at ) ) AS minutes, COUNT( a.due_at ) AS with_deadline, SUM( a.due_at < d.published_at ) AS late FROM %i a JOIN %i d ON d.id = a.article_id WHERE {$where}", array( $this->database->get_table( 'assignments' ), $this->database->get_table( 'article_details' ), ...$values ) ) : null;
		return array(
			'has_assignments' => $has_them,
			'assigned'        => (int) ( $row['assigned'] ?? 0 ),
			'average_minutes' => max( 0, (int) round( (float) ( $row['minutes'] ?? 0 ) ) ),
			'with_deadline'   => (int) ( $row['with_deadline'] ?? 0 ),
			'late'            => (int) ( $row['late'] ?? 0 ),
		);
	}
}
