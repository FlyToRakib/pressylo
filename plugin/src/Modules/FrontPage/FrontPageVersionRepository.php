<?php
/**
 * Versions of the front page and of section pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For each page one version is live, and at most one is being prepared.
 */
final class FrontPageVersionRepository extends Repository {

	/**
	 * How many old versions of a page are kept.
	 */
	private const KEPT = 30;

	/**
	 * The version of a page that readers see.
	 *
	 * @param string $page_key "front" or "section_12".
	 * @return array<string, mixed>|null
	 */
	public function find_live( string $page_key ): ?array {
		return $this->find_with_status( $page_key, array( FrontPageStatus::Live ) );
	}

	/**
	 * The version of a page that is being prepared.
	 *
	 * @param string $page_key "front" or "section_12".
	 * @return array<string, mixed>|null
	 */
	public function find_prepared( string $page_key ): ?array {
		return $this->find_with_status( $page_key, array( FrontPageStatus::Draft, FrontPageStatus::Scheduled ) );
	}

	/**
	 * The newest version in one of these states.
	 *
	 * @param string                $page_key The page.
	 * @param list<FrontPageStatus> $statuses States.
	 * @return array<string, mixed>|null
	 */
	private function find_with_status( string $page_key, array $statuses ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE page_key = %s AND status IN (' . Database::list_placeholders( count( $statuses ), '%s' ) . ') ORDER BY id DESC LIMIT 1', array( $this->get_full_table_name(), $page_key, ...array_column( $statuses, 'value' ) ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Versions that were or are live, the newest first.
	 *
	 * @param string $page_key The page.
	 * @return list<array<string, mixed>>
	 */
	public function find_published( string $page_key ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE page_key = %s AND status IN ( %s, %s ) ORDER BY published_at DESC, id DESC LIMIT %d', array( $this->get_full_table_name(), $page_key, FrontPageStatus::Live->value, FrontPageStatus::Old->value, self::KEPT ) ) );
	}

	/**
	 * Versions whose moment has come.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_due(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status = %s AND goes_live_at <= %s ORDER BY goes_live_at LIMIT 20', array( $this->get_full_table_name(), FrontPageStatus::Scheduled->value, gmdate( 'Y-m-d H:i:s' ) ) ) );
	}

	/**
	 * The live version of a page becomes an old one.
	 *
	 * @param string $page_key The page.
	 */
	public function retire_live( string $page_key ): void {
		$this->database->update( $this->get_table_name(), array( 'status' => FrontPageStatus::Old->value ), 'page_key = %s AND status = %s', array( $page_key, FrontPageStatus::Live->value ) );
	}

	/**
	 * Removes a version.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE version_id = %d', array( $this->database->get_table( 'front_page_placements' ), $id ) );
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Removes versions that nobody will need any more.
	 *
	 * @param string $page_key The page.
	 */
	public function delete_old( string $page_key ): void {
		foreach ( $this->database->select_rows( 'SELECT id FROM %i WHERE page_key = %s AND status = %s ORDER BY published_at DESC, id DESC LIMIT 100 OFFSET %d', array( $this->get_full_table_name(), $page_key, FrontPageStatus::Old->value, self::KEPT ) ) as $row ) {
			$this->delete( (int) $row['id'] );
		}
	}

	/**
	 * A section was removed, and its page with it.
	 *
	 * @param string $page_key The page.
	 */
	public function forget_page( string $page_key ): void {
		foreach ( $this->database->select_rows( 'SELECT id FROM %i WHERE page_key = %s', array( $this->get_full_table_name(), $page_key ) ) as $row ) {
			$this->delete( (int) $row['id'] );
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'front_page_versions';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'page_key'      => 'text',
			'layout_key'    => 'text',
			'zone_settings' => 'json',
			'status'        => 'text',
			'goes_live_at'  => 'text',
			'published_at'  => 'text',
			'published_by'  => 'int',
			'created_at'    => 'text',
			'created_by'    => 'int',
			'updated_at'    => 'text',
			'lock_version'  => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				page_key varchar(40) NOT NULL,
				layout_key varchar(60) NOT NULL,
				zone_settings longtext NOT NULL,
				status varchar(12) NOT NULL,
				goes_live_at datetime NULL,
				published_at datetime NULL,
				published_by bigint(20) unsigned NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY page_key (page_key,status,published_at),
				KEY goes_live_at (status,goes_live_at)';
	}
}
