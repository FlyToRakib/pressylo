<?php
/**
 * Invoices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each has its own copy of names, prices and tax.
 */
final class AdInvoiceRepository extends Repository {

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'        => 'status',
			'advertiser_id' => 'advertiser_id',
			'order_id'      => 'order_id',
		);
	}

	/**
	 * Filters by the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array(
			'search' => 'invoice_number',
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
	 * The next number without a gap. The caller has locked the settings.
	 */
	public function get_next_sequence(): int {
		return 1 + (int) $this->database->select_value( 'SELECT MAX(sequence) FROM %i', array( $this->get_full_table_name() ) );
	}

	/**
	 * Invoices of an order, the first one first.
	 *
	 * @param int $order_id The order.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_order( int $order_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id', array( $this->get_full_table_name(), $order_id ) ) );
	}

	/**
	 * Open invoices that should have been paid until a day.
	 *
	 * @param string $day The day.
	 * @return list<array<string, mixed>>
	 */
	public function find_due( string $day ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status = %s AND due_on = %s ORDER BY id LIMIT 500', array( $this->get_full_table_name(), InvoiceStatus::Issued->value, $day ) ) );
	}

	/**
	 * Invoices of some days that count as income.
	 *
	 * @param string    $from      First day.
	 * @param string    $until     Last day.
	 * @param list<int> $sales_ids Only of these salespeople. Empty for all.
	 * @return list<array<string, mixed>>
	 */
	public function find_issued( string $from, string $until, array $sales_ids ): array {
		$where = $sales_ids ? ' AND sales_user_id IN (' . Database::list_placeholders( count( $sales_ids ) ) . ')' : '';
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT * FROM %i WHERE issued_on BETWEEN %s AND %s AND status <> %s{$where} ORDER BY issued_on, id LIMIT 10000", array( $this->get_full_table_name(), $from, $until, InvoiceStatus::Cancelled->value, ...$sales_ids ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_invoices';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                 => 'int',
			'sequence'           => 'int',
			'invoice_number'     => 'text',
			'order_id'           => 'int',
			'advertiser_id'      => 'int',
			'sales_user_id'      => 'int',
			'credits_invoice_id' => 'int',
			'status'             => 'text',
			'parties'            => 'json',
			'invoice_lines'      => 'json',
			'currency'           => 'text',
			'net_amount'         => 'int',
			'discount_amount'    => 'int',
			'tax_name'           => 'text',
			'tax_rate'           => 'int',
			'tax_amount'         => 'int',
			'total_amount'       => 'int',
			'paid_amount'        => 'int',
			'credited_amount'    => 'int',
			'issued_on'          => 'text',
			'due_on'             => 'text',
			'sent_at'            => 'text',
			'note'               => 'text',
			'created_at'         => 'text',
			'created_by'         => 'int',
			'updated_at'         => 'text',
			'lock_version'       => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				sequence bigint(20) unsigned NOT NULL,
				invoice_number varchar(40) NOT NULL,
				order_id bigint(20) unsigned NOT NULL,
				advertiser_id bigint(20) unsigned NOT NULL,
				sales_user_id bigint(20) unsigned NOT NULL,
				credits_invoice_id bigint(20) unsigned NOT NULL,
				status varchar(10) NOT NULL,
				parties text NOT NULL,
				invoice_lines mediumtext NOT NULL,
				currency char(3) NOT NULL,
				net_amount bigint(20) NOT NULL,
				discount_amount bigint(20) NOT NULL,
				tax_name varchar(40) NOT NULL,
				tax_rate int(10) unsigned NOT NULL,
				tax_amount bigint(20) NOT NULL,
				total_amount bigint(20) NOT NULL,
				paid_amount bigint(20) NOT NULL,
				credited_amount bigint(20) NOT NULL,
				issued_on date NOT NULL,
				due_on date NOT NULL,
				sent_at datetime NULL,
				note text NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY sequence (sequence),
				KEY invoice_number (invoice_number),
				KEY order_id (order_id),
				KEY advertiser_id (advertiser_id,status),
				KEY sales_user_id (sales_user_id,status),
				KEY status (status,due_on),
				KEY issued_on (issued_on)';
	}
}
