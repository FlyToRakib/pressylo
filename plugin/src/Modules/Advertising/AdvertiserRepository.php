<?php
/**
 * Advertisers.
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
 * Companies that buy ads.
 */
final class AdvertiserRepository extends Repository {

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'ids'           => 'id',
			'is_active'     => 'is_active',
			'sales_user_id' => 'sales_user_id',
			'gets_report'   => 'gets_report',
		);
	}

	/**
	 * Filters by the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'name' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'id'   => 'id',
			'name' => 'name',
		);
	}

	/**
	 * Who sees which ones.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array(
			'own'        => 'sales_user_id',
			'advertiser' => 'id',
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'advertisers';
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
			'category'      => 'text',
			'contact_name'  => 'text',
			'email'         => 'text',
			'phone'         => 'text',
			'address'       => 'text',
			'tax_number'    => 'text',
			'sales_user_id' => 'int',
			'is_active'     => 'bool',
			'gets_report'   => 'bool',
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
				category varchar(20) NOT NULL,
				contact_name varchar(190) NOT NULL,
				email varchar(190) NOT NULL,
				phone varchar(40) NOT NULL,
				address text NOT NULL,
				tax_number varchar(60) NOT NULL,
				sales_user_id bigint(20) unsigned NOT NULL,
				is_active tinyint(1) NOT NULL,
				gets_report tinyint(1) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY name (name),
				KEY sales_user_id (sales_user_id,is_active),
				KEY is_active (is_active)';
	}
}
