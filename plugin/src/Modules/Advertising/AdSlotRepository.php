<?php
/**
 * Places for ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Own places, and what was changed about places of the theme.
 */
final class AdSlotRepository extends Repository {

	/**
	 * All of them. There are never many.
	 *
	 * @return array<string, array<string, mixed>> By key.
	 */
	public function find_all(): array {
		$rows = array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY name, id LIMIT 200', array( $this->get_full_table_name() ) ) );
		return array_column( $rows, null, 'slot_key' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_slots';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'slot_key'     => 'text',
			'name'         => 'text',
			'is_own'       => 'bool',
			'sizes'        => 'json',
			'is_active'    => 'bool',
			'is_exclusive' => 'bool',
			'rate_amount'  => 'int',
			'rate_model'   => 'text',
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
				slot_key varchar(60) NOT NULL,
				name varchar(120) NOT NULL,
				is_own tinyint(1) NOT NULL,
				sizes text NOT NULL,
				is_active tinyint(1) NOT NULL,
				is_exclusive tinyint(1) NOT NULL,
				rate_amount bigint(20) NOT NULL,
				rate_model varchar(10) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY slot_key (slot_key)';
	}
}
