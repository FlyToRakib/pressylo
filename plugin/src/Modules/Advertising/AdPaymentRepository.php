<?php
/**
 * Payments of advertisers.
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
 * Written down by hand.
 */
final class AdPaymentRepository extends Repository {

	/**
	 * Payments for an invoice.
	 *
	 * @param int $invoice_id The invoice.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_invoice( int $invoice_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE invoice_id = %d ORDER BY paid_on, id', array( $this->get_full_table_name(), $invoice_id ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_payments';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'invoice_id'   => 'int',
			'paid_on'      => 'text',
			'amount'       => 'int',
			'method'       => 'text',
			'reference'    => 'text',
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
				invoice_id bigint(20) unsigned NOT NULL,
				paid_on date NOT NULL,
				amount bigint(20) NOT NULL,
				method varchar(10) NOT NULL,
				reference varchar(190) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY invoice_id (invoice_id)';
	}
}
