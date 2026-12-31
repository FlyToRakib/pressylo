<?php
/**
 * A database query failed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its message may contain personal data, so it is never shown or stored. Only
 * the number of the database error is.
 */
final class DatabaseException extends RuntimeException {

	private const CHANGED_ROW     = 1020;
	private const DUPLICATE       = 1062;
	private const LOCK_TIMEOUT    = 1205;
	private const DEADLOCK        = 1213;
	private const LOST_CONNECTION = 2006;

	/**
	 * What the database said.
	 *
	 * @param string $message      Its message.
	 * @param int    $error_number Its number.
	 */
	public function __construct( string $message, public readonly int $error_number ) {
		parent::__construct( $message );
	}

	/**
	 * The connection was lost inside a transaction.
	 */
	public static function lost_connection(): self {
		return new self( 'The connection was lost inside a transaction.', self::LOST_CONNECTION );
	}

	/**
	 * The database has undone the transaction, but only another part of
	 * WordPress was told.
	 */
	public static function undone_transaction(): self {
		return new self( 'The transaction was undone.', self::DEADLOCK );
	}

	/**
	 * A row with the same unique value exists.
	 */
	public function is_duplicate(): bool {
		return self::DUPLICATE === $this->error_number;
	}

	/**
	 * Two requests waited for each other, and the database stopped this one.
	 */
	public function is_deadlock(): bool {
		return self::DEADLOCK === $this->error_number;
	}

	/**
	 * Two transactions waited for each other, or MariaDB refuses a row that
	 * was changed since the transaction began. Trying again helps.
	 */
	public function can_be_repeated(): bool {
		return in_array( $this->error_number, array( self::CHANGED_ROW, self::LOCK_TIMEOUT, self::DEADLOCK ), true );
	}
}
