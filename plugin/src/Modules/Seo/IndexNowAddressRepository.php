<?php
/**
 * Addresses that search engines should hear about.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They wait here until the next minute.
 */
final class IndexNowAddressRepository extends Repository {

	/**
	 * Adds an address once.
	 *
	 * @param string $url Full address.
	 */
	public function add( string $url ): void {
		$this->database->execute( 'INSERT IGNORE INTO %i ( url_hash, url, created_at ) VALUES ( %s, %s, %s )', array( $this->get_full_table_name(), hash( 'sha256', $url ), $url, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * The next ones.
	 *
	 * @param int $limit Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_next( int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $limit ) ) );
	}

	/**
	 * Removes those that were sent.
	 *
	 * @param int $id Up to this one.
	 */
	public function forget_until( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id <= %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Removes what is no news any more.
	 *
	 * @param string $moment In UTC.
	 */
	public function forget_older( string $moment ): void {
		$this->database->execute( 'DELETE FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $moment ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'index_now_addresses';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'         => 'int',
			'url_hash'   => 'text',
			'url'        => 'text',
			'created_at' => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				url_hash char(64) NOT NULL,
				url varchar(2000) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY url_hash (url_hash)';
	}
}
