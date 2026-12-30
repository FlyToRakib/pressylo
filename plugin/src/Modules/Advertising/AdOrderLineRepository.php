<?php
/**
 * Lines of orders.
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
 * One line for each thing that was sold.
 */
final class AdOrderLineRepository extends Repository {

	/**
	 * Lines of an order.
	 *
	 * @param int $order_id The order.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_order( int $order_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE order_id = %d ORDER BY position, id', array( $this->get_full_table_name(), $order_id ) ) );
	}

	/**
	 * Saves a line.
	 *
	 * @param int                       $id     The line. 0 for a new one.
	 * @param array<string, int|string> $values All columns but the id.
	 */
	public function save( int $id, array $values ): void {
		if ( $id ) {
			$this->database->update( $this->get_table_name(), $values, 'id = %d', array( $id ) );
		} else {
			$this->database->insert( $this->get_table_name(), $values );
		}
	}

	/**
	 * Takes a line away.
	 *
	 * @param int $id The line.
	 */
	public function remove( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_order_lines';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'          => 'int',
			'order_id'    => 'int',
			'position'    => 'int',
			'line_type'   => 'text',
			'label'       => 'text',
			'campaign_id' => 'int',
			'price_model' => 'text',
			'quantity'    => 'int',
			'unit_amount' => 'int',
			'amount'      => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL,
				position smallint(5) unsigned NOT NULL,
				line_type varchar(20) NOT NULL,
				label varchar(190) NOT NULL,
				campaign_id bigint(20) unsigned NOT NULL,
				price_model varchar(10) NOT NULL,
				quantity int(10) unsigned NOT NULL,
				unit_amount bigint(20) NOT NULL,
				amount bigint(20) NOT NULL,
				PRIMARY KEY  (id),
				KEY order_id (order_id,position),
				KEY campaign_id (campaign_id)';
	}
}
