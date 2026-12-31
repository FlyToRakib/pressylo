<?php
/**
 * Special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A package of articles about one event.
 */
final class CoveragePackageRepository extends Repository {

	/**
	 * The package with this address.
	 *
	 * @param string $slug Last part of the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_slug( string $slug ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE slug = %s', array( $this->get_full_table_name(), $slug ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Public packages, the newest first.
	 *
	 * @param int $limit  Most of them.
	 * @param int $offset How many are left out.
	 * @return list<array<string, mixed>>
	 */
	public function find_public( int $limit, int $offset = 0 ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status IN ( %s, %s ) ORDER BY published_at DESC, id DESC LIMIT %d OFFSET %d', array( $this->get_full_table_name(), CoverageStatus::Published->value, CoverageStatus::Archived->value, $limit, $offset ) ) );
	}

	/**
	 * The newest package that belongs on the front page.
	 *
	 * @return array<string, mixed>|null
	 */
	public function find_current(): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE status = %s ORDER BY published_at DESC, id DESC LIMIT 1', array( $this->get_full_table_name(), CoverageStatus::Published->value ) );
		return $row ? $this->convert_row( $row ) : null;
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
	 * Filters that look for the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'title' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'id'    => 'id',
			'title' => 'title',
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'coverage_packages';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'title'           => 'text',
			'slug'            => 'text',
			'introduction'    => 'text',
			'cover_id'        => 'int',
			'status'          => 'text',
			'live_article_id' => 'int',
			'timeline'        => 'json',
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
				title varchar(200) NOT NULL,
				slug varchar(120) NOT NULL,
				introduction text NOT NULL,
				cover_id bigint(20) unsigned NOT NULL,
				status varchar(12) NOT NULL,
				live_article_id bigint(20) unsigned NOT NULL,
				timeline mediumtext NOT NULL,
				published_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY title (title),
				KEY status (status,published_at)';
	}
}
