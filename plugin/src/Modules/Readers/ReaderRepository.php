<?php
/**
 * Accounts of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress has the accounts and their role. This table makes a list of two
 * hundred thousand readers fast, and knows who has confirmed the address.
 */
final class ReaderRepository {

	public const UNCONFIRMED = 'unconfirmed';
	public const ACTIVE      = 'active';
	public const SUSPENDED   = 'suspended';
	public const LEAVING     = 'leaving';

	private const TABLE = 'readers';

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Adds an account.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $status  See the names above.
	 */
	public function add( int $user_id, string $status ): void {
		$this->database->execute( 'INSERT IGNORE INTO %i (user_id, status, created_at) VALUES (%d, %s, %s)', array( $this->get_table(), $user_id, $status, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * State of an account. Empty when it is none of a reader.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function get_status( int $user_id ): string {
		return (string) $this->database->select_value( 'SELECT status FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Changes the state.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $status  New state.
	 * @param string $old     Only when this was the state. Empty for any.
	 * @return bool Whether something changed.
	 */
	public function set_status( int $user_id, string $status, string $old = '' ): bool {
		$and = '' === $old ? '' : ' AND status = %s';
		return 1 === $this->database->execute( "UPDATE %i SET status = %s WHERE user_id = %d{$and}", array( $this->get_table(), $status, $user_id, ...( '' === $old ? array() : array( $old ) ) ) );
	}

	/**
	 * Remembers a visit of the list "For you", and says when the last one was.
	 *
	 * @param int $user_id WordPress user.
	 * @return string In UTC. Empty at the first visit.
	 */
	public function visit( int $user_id ): string {
		$last = (string) $this->database->select_value( 'SELECT last_visit_at FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
		$this->database->execute( 'UPDATE %i SET last_visit_at = %s WHERE user_id = %d', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $user_id ) );
		return $last;
	}

	/**
	 * Forgets an account.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function forget( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Accounts in one state, the oldest first.
	 *
	 * @param string $status State.
	 * @param string $before Made before this moment.
	 * @param int    $limit  Most of them.
	 * @return list<int>
	 */
	public function find_old( string $status, string $before, int $limit ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT user_id FROM %i WHERE status = %s AND created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_table(), $status, $before, $limit ) ), 'user_id' ) );
	}

	/**
	 * A page of the list, the newest first.
	 *
	 * @param string $search Beginning of the email address or part of the name.
	 * @param string $status State, or empty.
	 * @param int    $before Accounts with a smaller number. 0 for the first page.
	 * @param int    $limit  Most of them.
	 * @return list<array<string, string|null>>
	 */
	public function find_page( string $search, string $status, int $before, int $limit ): array {
		global $wpdb;
		$where  = '1 = 1';
		$values = array();
		if ( '' !== $status ) {
			$where   .= ' AND r.status = %s';
			$values[] = $status;
		}
		if ( $before > 0 ) {
			$where   .= '' === $search ? ' AND r.user_id < %d' : ' AND u.ID < %d';
			$values[] = $before;
		}
		if ( '' !== $search ) {
			$where .= ' AND ( u.user_email LIKE %s OR u.display_name LIKE %s )';
			array_push( $values, $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%' );
		}
		$tables = array( $this->get_table(), $wpdb->users );
		$from   = '%i r JOIN %i u ON u.ID = r.user_id';
		$order  = 'r.user_id';
		if ( '' !== $search ) {
			// The words stand in the accounts. Beginning there saves looking up each of them.
			$tables = array_reverse( $tables );
			$from   = '%i u STRAIGHT_JOIN %i r ON r.user_id = u.ID';
			$order  = 'u.ID';
		}
		return array_values( $this->database->select_rows( "SELECT r.user_id, r.status, r.created_at, r.last_visit_at, u.display_name, u.user_email FROM {$from} WHERE {$where} ORDER BY {$order} DESC LIMIT %d", array( ...$tables, ...$values, $limit ) ) );
	}

	/**
	 * How many there are.
	 *
	 * @param string $since New ones since this moment.
	 * @return array{active: int, new: int}
	 */
	public function count( string $since ): array {
		return array(
			'active' => (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE status = 'active'", array( $this->get_table() ) ),
			'new'    => (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE status = 'active' AND created_at >= %s", array( $this->get_table(), $since ) ),
		);
	}

	/**
	 * Its full name.
	 */
	private function get_table(): string {
		return $this->database->get_table( self::TABLE );
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				user_id bigint(20) unsigned NOT NULL,
				status varchar(12) NOT NULL,
				created_at datetime NOT NULL,
				last_visit_at datetime NULL,
				PRIMARY KEY  (user_id),
				KEY status_created (status,created_at)';
	}
}
