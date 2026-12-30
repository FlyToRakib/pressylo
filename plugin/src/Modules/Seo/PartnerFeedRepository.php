<?php
/**
 * Feeds of partners.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only a hash of each key is kept, so nobody can read an address in the database.
 */
final class PartnerFeedRepository extends Repository {

	/**
	 * Most partners. A newspaper has a handful.
	 */
	public const MOST = 100;

	/**
	 * All of them.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY name LIMIT %d', array( $this->get_full_table_name(), self::MOST ) ) );
	}

	/**
	 * The partner who has a key.
	 *
	 * @param string $key The key in the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_key( string $key ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE key_hash = %s', array( $this->get_full_table_name(), hash( 'sha256', $key ) ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Remembers the day of the last visit.
	 *
	 * @param array<string, mixed> $row The partner.
	 */
	public function mark_used( array $row ): void {
		$today = wp_date( 'Y-m-d' );
		if ( $row['last_used_on'] !== $today ) {
			$this->database->execute( 'UPDATE %i SET last_used_on = %s WHERE id = %d', array( $this->get_full_table_name(), $today, $row['id'] ) );
		}
	}

	/**
	 * The address of this partner stops working.
	 *
	 * @param int $id The partner.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'partner_feeds';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'name'          => 'text',
			'key_hash'      => 'text',
			'section_id'    => 'int',
			'has_full_text' => 'bool',
			'last_used_on'  => 'text',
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
				name varchar(190) NOT NULL,
				key_hash char(64) NOT NULL,
				section_id bigint(20) unsigned NOT NULL,
				has_full_text tinyint(1) NOT NULL,
				last_used_on date NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY key_hash (key_hash)';
	}
}
