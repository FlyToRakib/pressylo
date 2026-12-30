<?php
/**
 * Addresses that want to know what happens.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The secret is stored encrypted.
 */
final class WebhookRepository extends Repository {

	/**
	 * All of them. There are only few.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY name, id LIMIT 100', array( $this->get_full_table_name() ) ) );
	}

	/**
	 * Remembers how the last message went. Not a change that anybody has made.
	 *
	 * @param int  $id    The webhook.
	 * @param int  $code  Answer of the other side. 0 for none.
	 * @param bool $is_ok Whether it was accepted.
	 * @param bool $is_last Whether nobody tries it again.
	 * @return int Messages in a row that never arrived.
	 */
	public function remember_answer( int $id, int $code, bool $is_ok, bool $is_last ): int {
		$this->database->execute(
			'UPDATE %i SET last_code = %d, last_sent_at = %s, failure_count = ' . ( $is_ok ? '0' : 'failure_count + ' . ( $is_last ? '1' : '0' ) ) . ' WHERE id = %d',
			array( $this->get_full_table_name(), $code, gmdate( 'Y-m-d H:i:s' ), $id )
		);
		return (int) $this->database->select_value( 'SELECT failure_count FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Deletes one with everything that was sent.
	 *
	 * @param int $id The webhook.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE webhook_id = %d', array( $this->database->get_table( 'webhook_deliveries' ), $id ) );
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'webhooks';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                   => 'int',
			'name'                 => 'text',
			'url'                  => 'text',
			'events'               => 'json',
			'secret_encrypted'     => 'text',
			'old_secret_encrypted' => 'text',
			'old_secret_until'     => 'text',
			'status'               => 'text',
			'failure_count'        => 'int',
			'last_code'            => 'int',
			'last_sent_at'         => 'text',
			'created_at'           => 'text',
			'created_by'           => 'int',
			'updated_at'           => 'text',
			'lock_version'         => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(120) NOT NULL,
				url varchar(500) NOT NULL,
				events text NOT NULL,
				secret_encrypted text NOT NULL,
				old_secret_encrypted text NOT NULL,
				old_secret_until datetime NULL,
				status varchar(20) NOT NULL,
				failure_count int(10) unsigned NOT NULL,
				last_code smallint(5) unsigned NOT NULL,
				last_sent_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id)';
	}
}
