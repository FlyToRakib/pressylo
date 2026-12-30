<?php
/**
 * Makes and changes tables.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use Pressylo\Core\Installation;
use Pressylo\Extension\ModuleRegistry;
use RuntimeException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the steps that are missing. A step counts only after every table,
 * column and index was found in the database.
 */
final class DatabaseUpdater {

	private const PROBLEM_OPTION = 'pressylo_database_problem';
	private const RETRY_AFTER    = 5 * MINUTE_IN_SECONDS;

	/**
	 * Seconds that a request waits for another one that is changing the tables.
	 */
	private const PATIENCE = 4;

	/**
	 * Tables of Action Scheduler, which runs our jobs.
	 */
	private const JOB_TABLES = array( 'actionscheduler_actions', 'actionscheduler_claims', 'actionscheduler_groups', 'actionscheduler_logs' );

	/**
	 * What is needed.
	 *
	 * @param Database       $database     The database.
	 * @param ModuleRegistry $modules      Modules with their steps.
	 * @param Installation   $installation Remembers what is done.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly ModuleRegistry $modules,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Whether all steps of all enabled modules are done. Needs no query.
	 */
	public function is_up_to_date(): bool {
		return $this->installation->get_database_version() === $this->get_wanted_version();
	}

	/**
	 * Why the last try failed. Empty when it did not.
	 */
	public function get_problem(): string {
		$problem = get_option( self::PROBLEM_OPTION );
		return is_array( $problem ) ? (string) ( $problem['reason'] ?? '' ) : '';
	}

	/**
	 * Runs all missing steps. When another request is doing it, this one waits a moment.
	 *
	 * @param bool $is_forced Do not wait 5 minutes after a failure.
	 * @return bool Whether everything is complete now.
	 */
	public function update( bool $is_forced = false ): bool {
		global $wpdb;
		$problem = get_option( self::PROBLEM_OPTION );
		if ( ! $is_forced && is_array( $problem ) && time() - (int) ( $problem['tried_at'] ?? 0 ) < self::RETRY_AFTER ) {
			return false;
		}
		// These names are the same for all databases of a server.
		$lock = 'pressylo_' . substr( hash( 'sha256', $wpdb->dbname . '|' . $this->database->get_table( 'update' ) ), 0, 40 );
		if ( '1' !== $this->database->select_value( 'SELECT GET_LOCK( %s, %d )', array( $lock, self::PATIENCE ) ) ) {
			return false;
		}
		try {
			$this->run_missing_steps();
			$this->installation->save_database_version( $this->get_wanted_version() );
			delete_option( self::PROBLEM_OPTION );
			return true;
		} catch ( Throwable $error ) {
			update_option(
				self::PROBLEM_OPTION,
				array(
					'tried_at' => time(),
					'reason'   => $error->getMessage(),
				),
				false
			);
			return false;
		} finally {
			$this->database->select_value( 'SELECT RELEASE_LOCK( %s )', array( $lock ) );
		}
	}

	/**
	 * Keys of the steps that are done, also those of add-ons that are switched off.
	 *
	 * @return list<string>
	 */
	public function list_finished_steps(): array {
		return array_keys( $this->get_finished_steps() );
	}

	/**
	 * Runs steps again after older data came back. Steps of an add-on that is
	 * switched off follow when it is switched on.
	 *
	 * @param list<string> $finished Steps that the older data had.
	 */
	public function repeat_steps_after( array $finished ): void {
		$later = array_values( array_diff( $this->list_finished_steps(), $finished ) );
		if ( $later ) {
			$this->database->execute( 'DELETE FROM %i WHERE migration_key IN (' . Database::list_placeholders( count( $later ), '%s' ) . ')', array( $this->database->get_table( 'database_migrations' ), ...$later ) );
			$this->installation->save_database_version( '' );
			$this->update( true );
		}
	}

	/**
	 * Everything that is missing in the tables of the steps already done.
	 *
	 * @return list<string> One sentence for each.
	 */
	public function find_missing_parts(): array {
		$problems = array();
		$found    = $this->read_parts();
		foreach ( $this->modules->get_migrations() as $migration ) {
			foreach ( $migration->tables as $table => $definition ) {
				$problem = $this->find_missing_part( $table, $definition, $found );
				if ( '' !== $problem ) {
					$problems[] = $problem;
				}
			}
		}
		$job_problem = $this->find_missing_job_table();
		return '' === $job_problem ? $problems : array( ...$problems, $job_problem );
	}

	/**
	 * Runs each step that is not recorded yet.
	 *
	 * @throws RuntimeException When a table is not complete afterwards.
	 */
	private function run_missing_steps(): void {
		$done = $this->get_finished_steps();
		foreach ( $this->modules->get_migrations() as $migration ) {
			if ( isset( $done[ $migration->key ] ) ) {
				continue;
			}
			foreach ( $migration->tables as $table => $definition ) {
				$this->create_table( $table, $definition );
				$problem = $this->find_missing_part( $table, $definition, $this->read_parts( $table ) );
				if ( '' !== $problem ) {
					throw new RuntimeException( esc_html( $problem ) );
				}
			}
			if ( $migration->run ) {
				( $migration->run )( $this->database );
			}
			$this->database->insert(
				'database_migrations',
				array(
					'migration_key' => $migration->key,
					'applied_at'    => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}
		$job_problem = $this->find_missing_job_table();
		if ( '' !== $job_problem ) {
			throw new RuntimeException( esc_html( $job_problem ) );
		}
	}

	/**
	 * Steps that are recorded.
	 *
	 * @return array<string, true>
	 */
	private function get_finished_steps(): array {
		$table = $this->database->get_table( 'database_migrations' );
		if ( ! $this->has_table( $table ) ) {
			return array();
		}
		return array_fill_keys( array_column( $this->database->select_rows( 'SELECT migration_key FROM %i', array( $table ) ), 'migration_key' ), true );
	}

	/**
	 * Makes a table or adds what is new.
	 *
	 * @param string $table      Name, without prefix.
	 * @param string $definition Columns and indexes.
	 */
	private function create_table( string $table, string $definition ): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$was_silent = $wpdb->suppress_errors();
		dbDelta( "CREATE TABLE {$this->database->get_table( $table )} (\n" . trim( $definition, "\n" ) . "\n) ENGINE=InnoDB {$wpdb->get_charset_collate()};" );
		$wpdb->suppress_errors( $was_silent );
	}

	/**
	 * The first column or index that a table does not have.
	 *
	 * @param string                      $table      Name, without prefix.
	 * @param string                      $definition Columns and indexes it must have.
	 * @param array<string, list<string>> $found      What the database has, from read_parts().
	 * @return string Empty when it is complete.
	 */
	private function find_missing_part( string $table, string $definition, array $found ): string {
		$name = $this->database->get_table( $table );
		if ( ! isset( $found[ "columns {$name}" ] ) ) {
			return "table {$name}";
		}
		$wanted  = Migration::read_parts( $definition );
		$missing = array_diff( $wanted['columns'], $found[ "columns {$name}" ] );
		if ( $missing ) {
			return "column {$name}." . reset( $missing );
		}
		$missing = array_diff( $wanted['indexes'], $found[ "indexes {$name}" ] ?? array() );
		return $missing ? "index {$name}." . reset( $missing ) : '';
	}

	/**
	 * Columns and indexes of our tables. Two queries, however many there are.
	 *
	 * @param string $table One table without prefix, or empty for all.
	 * @return array<string, list<string>> By "columns" or "indexes" and the full name.
	 */
	private function read_parts( string $table = '' ): array {
		global $wpdb;
		$pattern = $this->database->escape_like( '' === $table ? $wpdb->prefix . 'pressylo_' : $this->database->get_table( $table ) ) . ( '' === $table ? '%' : '' );
		$parts   = array();
		foreach ( array(
			'columns' => 'SELECT TABLE_NAME AS table_name, COLUMN_NAME AS part FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s',
			'indexes' => 'SELECT DISTINCT TABLE_NAME AS table_name, INDEX_NAME AS part FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s',
		) as $kind => $query ) {
			foreach ( $this->database->select_rows( $query, array( $pattern ) ) as $row ) {
				$parts[ "{$kind} {$row['table_name']}" ][] = (string) $row['part'];
			}
		}
		return $parts;
	}

	/**
	 * The first table of the job runner that does not exist.
	 */
	private function find_missing_job_table(): string {
		global $wpdb;
		foreach ( self::JOB_TABLES as $table ) {
			if ( ! $this->has_table( $wpdb->prefix . $table ) ) {
				// Its own update runs again when it thinks that it was never done.
				delete_option( 'schema-ActionScheduler_StoreSchema' );
				delete_option( 'schema-ActionScheduler_LoggerSchema' );
				return "table {$wpdb->prefix}{$table}";
			}
		}
		return '';
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $name Full name.
	 */
	private function has_table( string $name ): bool {
		global $wpdb;
		return null !== $this->database->select_value( 'SHOW TABLES LIKE %s', array( $wpdb->esc_like( $name ) ) );
	}

	/**
	 * Changes whenever the plugin or a step changes.
	 */
	private function get_wanted_version(): string {
		$keys = array_map( static fn( Migration $migration ): string => $migration->key, $this->modules->get_migrations() );
		return PRESSYLO_VERSION . ':' . substr( hash( 'sha256', implode( ',', $keys ) ), 0, 12 );
	}
}
