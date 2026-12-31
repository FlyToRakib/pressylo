<?php
/**
 * The only place that talks to the database.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use Closure;
use InvalidArgumentException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prepared queries, clear errors and transactions on top of $wpdb.
 *
 * Pressylo has its own tables for what WordPress lacks, such as visits,
 * campaigns and the audit log: millions of rows that post meta cannot search.
 */
final class Database {

	private const MOST_TRIES = 5;

	/**
	 * How often WordPress tries to connect again.
	 */
	private const RECONNECT_TRIES = 5;

	/**
	 * How many transactions are open inside each other. Only the outer one is
	 * a real one.
	 *
	 * @var int
	 */
	private int $depth = 0;

	/**
	 * Connection that the open transaction uses.
	 *
	 * @var int
	 */
	private int $connection_id = 0;

	/**
	 * What to do when the transaction is saved.
	 *
	 * @var list<callable(): void>
	 */
	private array $after_commit = array();

	/**
	 * What to do when the transaction is undone.
	 *
	 * @var list<callable(): void>
	 */
	private array $after_rollback = array();

	/**
	 * Failed queries of this request that were looked at.
	 *
	 * @var int
	 */
	private int $error_count = 0;

	/**
	 * Gets errors that happen after a transaction.
	 *
	 * @var (Closure(Throwable): void)|null
	 */
	private ?Closure $report_error = null;

	/**
	 * Tells who wants to know about errors that happen after a transaction.
	 *
	 * @param Closure(Throwable): void $report_error Gets the error.
	 */
	public function set_error_reporter( Closure $report_error ): void {
		$this->report_error = $report_error;
	}

	/**
	 * Full name of one of our tables.
	 *
	 * @param string $name Name without prefix, e.g. "audit_log_entries".
	 * @throws InvalidArgumentException When it is not a name.
	 */
	public function get_table( string $name ): string {
		global $wpdb;
		if ( 1 !== preg_match( '/^[a-z][a-z_]*$/D', $name ) ) {
			throw new InvalidArgumentException( 'Not the name of a table.' );
		}
		return $wpdb->prefix . 'pressylo_' . $name;
	}

	/**
	 * Many rows.
	 *
	 * @param string      $query  With placeholders: %i for names, %d, %f and %s for values.
	 * @param list<mixed> $values One for each placeholder.
	 * @return list<array<string, string|null>>
	 */
	public function select_rows( string $query, array $values ): array {
		global $wpdb;
		$this->run( $query, $values );
		/**
		 * All columns are text.
		 *
		 * @var list<array<string, string|null>> $rows
		 */
		$rows = array_map( static fn( object $row ): array => get_object_vars( $row ), $wpdb->last_result );
		return $rows;
	}

	/**
	 * One row.
	 *
	 * @param string      $query  With placeholders.
	 * @param list<mixed> $values One for each placeholder.
	 * @return array<string, string|null>|null
	 */
	public function select_row( string $query, array $values ): ?array {
		return $this->select_rows( $query, $values )[0] ?? null;
	}

	/**
	 * One value.
	 *
	 * @param string      $query  With placeholders.
	 * @param list<mixed> $values One for each placeholder.
	 */
	public function select_value( string $query, array $values ): ?string {
		$row = $this->select_row( $query, $values );
		return null === $row ? null : array_values( $row )[0];
	}

	/**
	 * Changes rows.
	 *
	 * @param string      $query  With placeholders.
	 * @param list<mixed> $values One for each placeholder.
	 * @return int Rows that were changed.
	 */
	public function execute( string $query, array $values ): int {
		return $this->run( $query, $values );
	}

	/**
	 * Adds a row.
	 *
	 * @param string                               $table Name of the table, without prefix.
	 * @param array<string, int|float|string|null> $row   Values by column.
	 * @return int Its id.
	 */
	public function insert( string $table, array $row ): int {
		global $wpdb;
		$this->insert_many( $table, array( $row ) );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Adds several rows with the same columns in one query.
	 *
	 * @param string                                     $table Name of the table, without prefix.
	 * @param list<array<string, int|float|string|null>> $rows  Values by column.
	 */
	public function insert_many( string $table, array $rows ): void {
		if ( ! $rows ) {
			return;
		}
		$columns = array_keys( $rows[0] );
		$values  = array( $this->get_table( $table ), ...$columns );
		$lines   = array();
		foreach ( $rows as $row ) {
			$placeholders = array();
			foreach ( $columns as $column ) {
				$placeholders[] = $this->add_value( $row[ $column ], $values );
			}
			$lines[] = '(' . implode( ', ', $placeholders ) . ')';
		}
		$this->run( 'INSERT INTO %i (' . implode( ', ', array_fill( 0, count( $columns ), '%i' ) ) . ') VALUES ' . implode( ', ', $lines ), $values );
	}

	/**
	 * Changes columns of the rows that match.
	 *
	 * @param string                               $table     Name of the table, without prefix.
	 * @param array<string, int|float|string|null> $changes   New values by column.
	 * @param string                               $condition What comes after WHERE, with placeholders.
	 * @param list<mixed>                          $values    Values of the condition.
	 * @return int Rows that were changed.
	 */
	public function update( string $table, array $changes, string $condition, array $values ): int {
		$all_values  = array( $this->get_table( $table ) );
		$assignments = array();
		foreach ( $changes as $column => $value ) {
			$all_values[]  = $column;
			$assignments[] = '%i = ' . $this->add_value( $value, $all_values );
		}
		return $this->run( 'UPDATE %i SET ' . implode( ', ', $assignments ) . " WHERE {$condition}", array( ...$all_values, ...$values ) );
	}

	/**
	 * Placeholders for a list of numbers, e.g. "%d, %d, %d".
	 *
	 * @param int    $count How many. Must not be zero.
	 * @param string $kind  "%d" for numbers, "%s" for texts.
	 */
	public static function list_placeholders( int $count, string $kind = '%d' ): string {
		return implode( ', ', array_fill( 0, $count, $kind ) );
	}

	/**
	 * Runs work that is saved completely or not at all. When it met a
	 * deadlock it runs again, so the work must not change anything else.
	 *
	 * @template Result
	 * @param callable(): Result $work The work.
	 * @return Result
	 * @throws DatabaseException When the database fails. What the work throws comes through as well.
	 */
	public function run_transaction( callable $work ): mixed {
		if ( $this->depth > 0 ) {
			++$this->depth;
			try {
				return $work();
			} finally {
				--$this->depth;
			}
		}
		for ( $attempt = 1; ; $attempt++ ) {
			try {
				return $this->try_transaction( $work );
			} catch ( DatabaseException $error ) {
				if ( ! $error->can_be_repeated() || $attempt >= self::MOST_TRIES ) {
					throw $error;
				}
				usleep( random_int( 5000, 30000 ) * $attempt );
			}
		}
	}

	/**
	 * Names of all our tables that exist.
	 *
	 * @return list<string>
	 */
	public function list_tables(): array {
		global $wpdb;
		$start = $wpdb->prefix . 'pressylo_';
		$rows  = $this->select_rows( 'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s ORDER BY TABLE_NAME', array( $this->escape_like( $start ) . '%' ) );
		return array_map( static fn( array $row ): string => substr( (string) $row['name'], strlen( $start ) ), $rows );
	}

	/**
	 * A text for the beginning of a LIKE.
	 *
	 * @param string $text Any text.
	 */
	public function escape_like( string $text ): string {
		global $wpdb;
		return $wpdb->esc_like( $text );
	}

	/**
	 * Runs something after the data is really saved: at once when no
	 * transaction is open. For emails, jobs and events.
	 *
	 * @param callable(): void $callback What to run.
	 */
	public function after_commit( callable $callback ): void {
		if ( 0 === $this->depth ) {
			$callback();
			return;
		}
		$this->after_commit[] = $callback;
	}

	/**
	 * Runs something when the open transaction is undone. For caches.
	 *
	 * @param callable(): void $callback What to run.
	 */
	public function after_rollback( callable $callback ): void {
		if ( $this->depth > 0 ) {
			$this->after_rollback[] = $callback;
		}
	}

	/**
	 * Whether a transaction is open.
	 */
	public function is_in_transaction(): bool {
		return $this->depth > 0;
	}

	/**
	 * One try of a transaction.
	 *
	 * @template Result
	 * @param callable(): Result $work  The work.
	 * @param string             $start How it begins.
	 * @return Result
	 * @throws Throwable What the work has thrown.
	 */
	private function try_transaction( callable $work, string $start = 'START TRANSACTION' ): mixed {
		$this->run( $start, array() );
		$this->error_count   = self::count_errors();
		$this->connection_id = $this->get_connection_id();
		$this->depth         = 1;
		$this->forbid_reconnecting( true );
		try {
			$result = $work();
			$this->run( 'COMMIT', array() );
		} catch ( Throwable $error ) {
			$this->depth = 0;
			$this->forbid_reconnecting( false );
			$this->roll_back();
			throw $error;
		}
		$this->depth = 0;
		$this->forbid_reconnecting( false );
		$this->run_callbacks( $this->after_commit );
		return $result;
	}

	/**
	 * WordPress connects again by itself when the connection was lost. Inside
	 * a transaction the first half of the work would be gone then and the
	 * second half saved. So it must not, and what WordPress does instead,
	 * ending the request, becomes an exception.
	 *
	 * @param bool $is_forbidden Whether a transaction is open.
	 */
	private function forbid_reconnecting( bool $is_forbidden ): void {
		global $wpdb;
		$wpdb->reconnect_retries = $is_forbidden ? 0 : self::RECONNECT_TRIES;
		foreach ( array( 'wp_die_handler', 'wp_die_json_handler', 'wp_die_ajax_handler' ) as $filter ) {
			if ( $is_forbidden ) {
				add_filter( $filter, array( $this, 'get_stop_handler' ), PHP_INT_MAX );
			} else {
				remove_filter( $filter, array( $this, 'get_stop_handler' ), PHP_INT_MAX );
			}
		}
	}

	/**
	 * What runs instead of ending the request.
	 *
	 * @return Closure(): never It throws a DatabaseException.
	 */
	public function get_stop_handler(): Closure {
		return self::stop( ... );
	}

	/**
	 * Reports that the connection is gone.
	 *
	 * @throws DatabaseException Always.
	 */
	private static function stop(): never {
		throw DatabaseException::lost_connection();
	}

	/**
	 * Undoes the transaction and tells the caches.
	 */
	private function roll_back(): void {
		try {
			$this->run( 'ROLLBACK', array() );
		} catch ( DatabaseException ) {
			// The connection is gone, and the database has undone everything itself.
			$this->connection_id = 0;
		}
		$this->run_callbacks( $this->after_rollback );
	}

	/**
	 * Runs what waited for the end of the transaction. It cannot change the
	 * outcome any more, so an error in it is only reported.
	 *
	 * @param list<callable(): void> $callbacks What waited.
	 */
	private function run_callbacks( array $callbacks ): void {
		$this->after_commit   = array();
		$this->after_rollback = array();
		foreach ( $callbacks as $callback ) {
			try {
				$callback();
			} catch ( Throwable $error ) {
				if ( $this->report_error ) {
					( $this->report_error )( $error );
				}
			}
		}
	}

	/**
	 * Placeholder for a value. $wpdb->prepare() cannot write NULL.
	 *
	 * @param int|float|string|null $value  The value.
	 * @param list<mixed>           $values Values so far.
	 */
	private function add_value( int|float|string|null $value, array &$values ): string {
		if ( null === $value ) {
			return 'NULL';
		}
		$values[] = $value;
		return is_int( $value ) ? '%d' : '%s';
	}

	/**
	 * Runs a query and turns an error into an exception. After a deadlock a
	 * query outside of a transaction runs again: the database has undone all of it.
	 *
	 * @param string      $query   With placeholders.
	 * @param list<mixed> $values  One for each placeholder.
	 * @param int         $attempt Which try it is.
	 * @return int Rows that were found or changed.
	 * @throws DatabaseException When it failed.
	 */
	private function run( string $query, array $values, int $attempt = 1 ): int {
		global $wpdb;
		$this->check_transaction( $query );
		$was_silent = $wpdb->suppress_errors();
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- This is the one place where queries are prepared: every caller gives placeholders and values apart. Callers cache what is worth caching.
		$result = $wpdb->query( $values ? (string) $wpdb->prepare( $query, $values ) : $query );
		// phpcs:enable
		$wpdb->suppress_errors( $was_silent );
		if ( false === $result ) {
			$error = new DatabaseException( $wpdb->last_error, $wpdb->dbh instanceof \mysqli ? $wpdb->dbh->errno : 0 );
			if ( 0 === $this->depth && $error->is_deadlock() && $attempt < self::MOST_TRIES ) {
				usleep( random_int( 5000, 30000 ) * $attempt );
				return $this->run( $query, $values, $attempt + 1 );
			}
			throw $error;
		}
		if ( $this->depth > 0 && $this->connection_id !== $this->get_connection_id() ) {
			// Other code has made a new connection.
			throw DatabaseException::lost_connection();
		}
		return is_int( $result ) ? $result : 0;
	}

	/**
	 * Stops when the database has undone the transaction because of a query of
	 * WordPress or another plugin. They ignore the error, and everything after
	 * it would be saved alone.
	 *
	 * @param string $query The next query.
	 * @throws DatabaseException When the transaction is gone.
	 */
	private function check_transaction( string $query ): void {
		global $EZSQL_ERROR;
		if ( 0 === $this->depth || 'ROLLBACK' === $query || self::count_errors() === $this->error_count ) {
			return;
		}
		$new_errors        = array_slice( (array) $EZSQL_ERROR, $this->error_count );
		$this->error_count = self::count_errors();
		foreach ( $new_errors as $error ) {
			// The words of MySQL and MariaDB for a deadlock, a long wait and a changed row.
			if ( str_contains( (string) ( $error['error_str'] ?? '' ), 'try restarting transaction' ) ) {
				throw DatabaseException::undone_transaction();
			}
		}
	}

	/**
	 * Failed queries of this request. WordPress keeps a list of them.
	 */
	private static function count_errors(): int {
		global $EZSQL_ERROR;
		return count( (array) $EZSQL_ERROR );
	}

	/**
	 * Number of the current connection.
	 */
	private function get_connection_id(): int {
		global $wpdb;
		return $wpdb->dbh instanceof \mysqli ? (int) $wpdb->dbh->thread_id : 0;
	}
}
