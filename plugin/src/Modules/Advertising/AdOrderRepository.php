<?php
/**
 * Orders of advertisers.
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
 * What was sold, with its price.
 */
final class AdOrderRepository extends Repository {

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'        => 'status',
			'advertiser_id' => 'advertiser_id',
		);
	}

	/**
	 * Filters by the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array(
			'search' => 'order_number',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'id' => 'id',
		);
	}

	/**
	 * Gives a new order its number.
	 *
	 * @param int    $id     The order.
	 * @param string $number The number.
	 */
	public function set_number( int $id, string $number ): void {
		$this->database->execute( 'UPDATE %i SET order_number = %s WHERE id = %d', array( $this->get_full_table_name(), $number, $id ) );
	}

	/**
	 * Who sees which ones.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array(
			'own'        => 'sales_user_id',
			'advertiser' => 'advertiser_id',
		);
	}

	/**
	 * Gives them to another salesperson.
	 *
	 * @param int $advertiser_id The advertiser.
	 * @param int $user_id       The new salesperson.
	 */
	public function change_sales_person( int $advertiser_id, int $user_id ): void {
		$this->database->execute( 'UPDATE %i SET sales_user_id = %d WHERE advertiser_id = %d', array( $this->get_full_table_name(), $user_id, $advertiser_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_orders';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'order_number'    => 'text',
			'advertiser_id'   => 'int',
			'sales_user_id'   => 'int',
			'status'          => 'text',
			'starts_on'       => 'text',
			'ends_on'         => 'text',
			'currency'        => 'text',
			'net_amount'      => 'int',
			'discount_amount' => 'int',
			'tax_rate'        => 'int',
			'tax_amount'      => 'int',
			'total_amount'    => 'int',
			'note'            => 'text',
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
				order_number varchar(30) NOT NULL,
				advertiser_id bigint(20) unsigned NOT NULL,
				sales_user_id bigint(20) unsigned NOT NULL,
				status varchar(10) NOT NULL,
				starts_on date NULL,
				ends_on date NULL,
				currency char(3) NOT NULL,
				net_amount bigint(20) NOT NULL,
				discount_amount bigint(20) NOT NULL,
				tax_rate int(10) unsigned NOT NULL,
				tax_amount bigint(20) NOT NULL,
				total_amount bigint(20) NOT NULL,
				note text NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY order_number (order_number),
				KEY advertiser_id (advertiser_id,status),
				KEY sales_user_id (sales_user_id,status),
				KEY status (status)';
	}
}
