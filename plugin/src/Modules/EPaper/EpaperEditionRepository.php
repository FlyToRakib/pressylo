<?php
/**
 * Editions of the e-paper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One for each day, or several with a name, e.g. for the city and the country.
 */
final class EpaperEditionRepository extends Repository {

	public const DRAFT     = 'draft';
	public const PUBLISHED = 'published';

	/**
	 * Editions of one day.
	 *
	 * @param string $day Year, month and day.
	 * @return list<array<string, mixed>>
	 */
	public function find_by_day( string $day ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE edition_on = %s ORDER BY id LIMIT 20', array( $this->get_full_table_name(), $day ) ) );
	}

	/**
	 * Public editions, the newest first.
	 *
	 * @param int    $limit  Most of them.
	 * @param int    $offset How many are left out.
	 * @param string $month  Only of this month, e.g. "2026-12".
	 * @return list<array<string, mixed>>
	 */
	public function find_public( int $limit, int $offset = 0, string $month = '' ): array {
		$from = '' === $month ? '1000-01-01' : "{$month}-01";
		$to   = '' === $month ? '9999-12-31' : "{$month}-31";
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status = %s AND edition_on BETWEEN %s AND %s ORDER BY edition_on DESC, id LIMIT %d OFFSET %d', array( $this->get_full_table_name(), self::PUBLISHED, $from, $to, $limit, $offset ) ) );
	}

	/**
	 * Months with public editions, the newest first.
	 *
	 * @return list<string> E.g. "2026-12".
	 */
	public function list_months(): array {
		$rows = $this->database->select_rows( 'SELECT DISTINCT LEFT( edition_on, 7 ) AS edition_month FROM %i WHERE status = %s ORDER BY edition_month DESC LIMIT 600', array( $this->get_full_table_name(), self::PUBLISHED ) );
		return array_map( strval( ... ), array_column( $rows, 'edition_month' ) );
	}

	/**
	 * Removes an edition.
	 *
	 * @param int $id The edition.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * The PDF was deleted in the media library. Pages that were made from it stay.
	 *
	 * @param int $file_id The PDF.
	 */
	public function forget_file( int $file_id ): void {
		$this->database->execute( "UPDATE %i SET file_id = 0, pdf_state = 'none' WHERE file_id = %d", array( $this->get_full_table_name(), $file_id ) );
	}

	/**
	 * Whether readers see a file in one of the editions.
	 *
	 * @param int $file_id A PDF or a picture of a page.
	 */
	public function is_file_public( int $file_id ): bool {
		return array() !== $this->database->select_rows( 'SELECT e.id FROM %i e LEFT JOIN %i p ON p.edition_id = e.id AND p.image_id = %d WHERE e.status = %s AND ( e.file_id = %d OR p.id IS NOT NULL ) LIMIT 1', array( $this->get_full_table_name(), $this->database->get_table( 'epaper_pages' ), $file_id, self::PUBLISHED, $file_id ) );
	}

	/**
	 * What the list can be filtered by.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'status' => 'status' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'edition_on' => 'edition_on',
			'id'         => 'id',
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'epaper_editions';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'edition_on'   => 'text',
			'edition_name' => 'text',
			'file_id'      => 'int',
			'pdf_state'    => 'text',
			'problem'      => 'text',
			'status'       => 'text',
			'published_at' => 'text',
			'created_at'   => 'text',
			'created_by'   => 'int',
			'updated_at'   => 'text',
			'lock_version' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				edition_on date NOT NULL,
				edition_name varchar(80) NOT NULL,
				file_id bigint(20) unsigned NOT NULL,
				pdf_state varchar(12) NOT NULL,
				problem varchar(300) NOT NULL,
				status varchar(12) NOT NULL,
				published_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY edition (edition_on,edition_name),
				KEY status_day (status,edition_on)';
	}
}
