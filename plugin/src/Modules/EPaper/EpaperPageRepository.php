<?php
/**
 * Pages of the e-paper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page is a picture of the media library, or was made from the PDF. Then its
 * files lie beside, so they do not fill the library.
 */
final class EpaperPageRepository extends Repository {

	public const MOST = 200;

	/**
	 * Pages of an edition in their order.
	 *
	 * @param int $edition_id The edition.
	 * @return list<array<string, mixed>>
	 */
	public function find_for( int $edition_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE edition_id = %d ORDER BY page_number, id LIMIT %d', array( $this->get_full_table_name(), $edition_id, self::MOST ) ) );
	}

	/**
	 * First page and number of pages of several editions.
	 *
	 * @param list<int> $edition_ids Editions.
	 * @return array<int, array{first: array<string, mixed>, count: int}>
	 */
	public function find_first( array $edition_ids ): array {
		if ( ! $edition_ids ) {
			return array();
		}
		$places = Database::list_placeholders( count( $edition_ids ) );
		$found  = array();
		$rows   = $this->database->select_rows( "SELECT p.*, c.page_count FROM %i p JOIN ( SELECT edition_id, MIN( page_number ) AS page_number, COUNT(*) AS page_count FROM %i WHERE edition_id IN ({$places}) GROUP BY edition_id ) c ON c.edition_id = p.edition_id AND c.page_number = p.page_number", array( $this->get_full_table_name(), $this->get_full_table_name(), ...$edition_ids ) );
		foreach ( $rows as $row ) {
			$found[ (int) $row['edition_id'] ] = array(
				'first' => $this->convert_row( $row ),
				'count' => (int) $row['page_count'],
			);
		}
		return $found;
	}

	/**
	 * Puts these pages in place of the former ones.
	 *
	 * @param int                        $edition_id The edition.
	 * @param list<array<string, mixed>> $pages      "image_id", "file_name", "width", "height" and "title".
	 */
	public function replace( int $edition_id, array $pages ): void {
		$this->database->execute( 'DELETE FROM %i WHERE edition_id = %d', array( $this->get_full_table_name(), $edition_id ) );
		$rows = array();
		foreach ( $pages as $index => $page ) {
			$rows[] = array(
				'edition_id'  => $edition_id,
				'page_number' => $index + 1,
			) + array_intersect_key( $page, array_flip( array( 'image_id', 'file_name', 'width', 'height', 'title' ) ) );
		}
		if ( $rows ) {
			$this->database->insert_many( $this->get_table_name(), $rows );
		}
	}

	/**
	 * Adds one page at the end.
	 *
	 * @param int                  $edition_id The edition.
	 * @param int                  $number     Its number.
	 * @param array<string, mixed> $page       As above.
	 */
	public function add( int $edition_id, int $number, array $page ): void {
		$this->database->execute( 'DELETE FROM %i WHERE edition_id = %d AND page_number = %d', array( $this->get_full_table_name(), $edition_id, $number ) );
		$this->database->insert(
			$this->get_table_name(),
			array(
				'edition_id'  => $edition_id,
				'page_number' => $number,
			) + $page
		);
	}

	/**
	 * A picture was deleted in the media library.
	 *
	 * @param int $image_id The picture.
	 */
	public function forget_image( int $image_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE image_id = %d', array( $this->get_full_table_name(), $image_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'epaper_pages';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'          => 'int',
			'edition_id'  => 'int',
			'page_number' => 'int',
			'image_id'    => 'int',
			'file_name'   => 'text',
			'width'       => 'int',
			'height'      => 'int',
			'title'       => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				edition_id bigint(20) unsigned NOT NULL,
				page_number smallint(5) unsigned NOT NULL,
				image_id bigint(20) unsigned NOT NULL,
				file_name varchar(100) NOT NULL,
				width smallint(5) unsigned NOT NULL,
				height smallint(5) unsigned NOT NULL,
				title varchar(120) NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY edition_page (edition_id,page_number)';
	}
}
