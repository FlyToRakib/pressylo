<?php
/**
 * Table of the templates of photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds own templates and changes to those that come with the plugin.
 */
final class PhotocardTemplateRepository extends Repository {

	/**
	 * All rows.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY id LIMIT 100', array( $this->get_full_table_name() ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'photocard_templates';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'template_key' => 'text',
			'name'         => 'text',
			'design'       => 'text',
			'settings'     => 'json',
			'is_active'    => 'bool',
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
				template_key varchar(60) NOT NULL,
				name varchar(120) NOT NULL,
				design varchar(20) NOT NULL,
				settings text NOT NULL,
				is_active tinyint(1) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY template_key (template_key)';
	}
}
