<?php
/**
 * Links in articles that were tried.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each address, however many articles use it.
 */
final class CheckedLinkRepository extends Repository {

	/**
	 * A page can be away for an hour. Only the second time counts.
	 */
	public const BROKEN_AFTER = 2;

	/**
	 * Saves what an address has answered.
	 *
	 * @param string $url       The address.
	 * @param bool   $is_broken Whether there is nothing.
	 */
	public function save( string $url, bool $is_broken ): void {
		$this->database->execute(
			'INSERT INTO %i ( address_hash, address, failed_count, checked_at ) VALUES ( %s, %s, %d, %s ) ON DUPLICATE KEY UPDATE failed_count = IF( VALUES( failed_count ) = 0, 0, LEAST( failed_count + 1, 100 ) ), checked_at = VALUES( checked_at )',
			array( $this->get_full_table_name(), self::write_hash( $url ), $url, (int) $is_broken, gmdate( 'Y-m-d H:i:s' ) )
		);
	}

	/**
	 * Addresses that did not answer well and are tried again.
	 *
	 * @param string $before Last try before this moment, in UTC.
	 * @param int    $limit  Most of them.
	 * @return list<string>
	 */
	public function find_failed( string $before, int $limit ): array {
		return array_map( strval( ... ), array_column( $this->database->select_rows( 'SELECT address FROM %i WHERE failed_count > 0 AND checked_at < %s ORDER BY checked_at LIMIT %d', array( $this->get_full_table_name(), $before, $limit ) ), 'address' ) );
	}

	/**
	 * Those of some addresses that are known already.
	 *
	 * @param list<string> $urls  Addresses.
	 * @param string       $since Tried after this moment, in UTC.
	 * @return list<string>
	 */
	public function find_known( array $urls, string $since ): array {
		return $urls ? array_map( strval( ... ), array_column( $this->database->select_rows( 'SELECT address FROM %i WHERE address_hash IN ( ' . Database::list_placeholders( count( $urls ), '%s' ) . ' ) AND ( failed_count > 0 OR checked_at > %s )', array( $this->get_full_table_name(), ...array_map( self::write_hash( ... ), $urls ), $since ) ), 'address' ) ) : array();
	}

	/**
	 * Those of some addresses that lead nowhere.
	 *
	 * @param list<string> $urls Addresses.
	 * @return list<string>
	 */
	public function find_broken( array $urls ): array {
		return $urls ? array_map( strval( ... ), array_column( $this->database->select_rows( 'SELECT address FROM %i WHERE address_hash IN ( ' . Database::list_placeholders( count( $urls ), '%s' ) . ' ) AND failed_count >= %d', array( $this->get_full_table_name(), ...array_map( self::write_hash( ... ), $urls ), self::BROKEN_AFTER ) ), 'address' ) ) : array();
	}

	/**
	 * Forgets what was not tried for a long time.
	 *
	 * @param string $before In UTC.
	 */
	public function clean_up( string $before ): void {
		$this->database->execute( 'DELETE FROM %i WHERE checked_at < %s LIMIT 5000', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Short form of an address, for the index.
	 *
	 * @param string $url The address.
	 */
	private static function write_hash( string $url ): string {
		return hash( 'sha256', $url );
	}

	/**
	 * Filters.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array();
	}

	/**
	 * Orders.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'checked_at' => 'checked_at' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'checked_links';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'address_hash' => 'text',
			'address'      => 'text',
			'failed_count' => 'int',
			'checked_at'   => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				address_hash char(64) NOT NULL,
				address text NOT NULL,
				failed_count tinyint(3) unsigned NOT NULL DEFAULT 0,
				checked_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY address_hash (address_hash),
				KEY failed_checked (failed_count,checked_at)';
	}
}
