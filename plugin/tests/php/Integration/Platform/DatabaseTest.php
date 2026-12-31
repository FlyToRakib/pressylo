<?php
/**
 * Tables and transactions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\DatabaseException;
use Pressylo\Platform\Data\DatabaseUpdater;
use Pressylo\Tests\Integration\IntegrationTestCase;
use RuntimeException;

/**
 * Everything or nothing is saved, and missing parts are repaired.
 */
final class DatabaseTest extends IntegrationTestCase {

	/**
	 * Adds a note.
	 */
	private static function add_note( string $title ): int {
		return self::get( Database::class )->insert(
			'sample_notes',
			array(
				'section_id'   => 1,
				'title'        => $title,
				'created_at'   => '2026-01-01 00:00:00',
				'created_by'   => 0,
				'updated_at'   => '2026-01-01 00:00:00',
				'lock_version' => 1,
			)
		);
	}

	public function test_a_failure_undoes_everything_and_tells_the_caches(): void {
		$database = self::get( Database::class );
		$heard    = array();
		try {
			$database->run_transaction(
				static function () use ( $database, &$heard ): void {
					$database->after_commit(
						static function () use ( &$heard ): void {
							$heard[] = 'saved';
						}
					);
					$database->after_rollback(
						static function () use ( &$heard ): void {
							$heard[] = 'undone';
						}
					);
					$database->run_transaction( static fn() => self::add_note( 'inner' ) );
					throw new RuntimeException( 'Stop.' );
				}
			);
		} catch ( RuntimeException ) {
			$heard[] = 'thrown';
		}
		self::assertSame( array( 'undone', 'thrown' ), $heard );
		self::assertSame( array(), self::read_rows( 'sample_notes' ) );
		self::assertFalse( $database->is_in_transaction() );
	}

	public function test_a_deadlock_is_tried_again(): void {
		$tries = 0;
		self::get( Database::class )->run_transaction(
			static function () use ( &$tries ): void {
				self::add_note( 'once' );
				if ( ++$tries < 3 ) {
					throw new DatabaseException( 'Deadlock found', 1213 );
				}
			}
		);
		self::assertSame( 3, $tries );
		self::assertCount( 1, self::read_rows( 'sample_notes' ) );
	}

	public function test_a_single_query_is_tried_again_after_a_deadlock(): void {
		$tries = 0;
		$stop  = static function ( string $query ) use ( &$tries ): string {
			if ( ! str_contains( $query, 'pressylo_test_lock' ) || ++$tries > 2 ) {
				return $query;
			}
			return "SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found'";
		};
		add_filter( 'query', $stop );
		global $wpdb;
		$count = self::get( Database::class )->execute( "INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, '1', 'off' )", array( $wpdb->options, 'pressylo_test_lock' ) );
		remove_filter( 'query', $stop );
		self::assertSame( array( 1, 3 ), array( $count, $tries ) );
	}

	public function test_missing_parts_are_found(): void {
		$database = self::get( Database::class );
		$updater  = self::get( DatabaseUpdater::class );
		self::assertTrue( $updater->is_up_to_date() );
		self::assertSame( array(), $updater->find_missing_parts() );
		$table = $database->get_table( 'sample_notes' );
		$database->execute( 'ALTER TABLE %i DROP KEY title', array( $table ) );
		self::assertSame( array( "index {$table}.title" ), $updater->find_missing_parts() );
		$database->execute( 'DELETE FROM %i WHERE migration_key = %s', array( $database->get_table( 'database_migrations' ), 'sample_0001' ) );
		self::assertTrue( $updater->update( true ) );
		self::assertSame( array(), $updater->find_missing_parts() );
	}

	public function test_all_tables_follow_the_rules(): void {
		$rows = self::get( Database::class )->select_rows( 'SELECT TABLE_NAME AS name, ENGINE AS engine, TABLE_COLLATION AS collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s', array( '%pressylo\_%' ) );
		self::assertGreaterThan( 4, count( $rows ) );
		foreach ( $rows as $row ) {
			self::assertSame( 'InnoDB', $row['engine'], (string) $row['name'] );
			self::assertStringStartsWith( 'utf8mb4', (string) $row['collation'] );
		}
		$columns = self::get( Database::class )->select_rows( "SELECT COLUMN_NAME AS name, DATA_TYPE AS type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s AND ( COLUMN_NAME LIKE %s OR DATA_TYPE = 'timestamp' )", array( '%pressylo\_%', '%\_at' ) );
		self::assertSame( array( 'datetime' ), array_values( array_unique( array_column( $columns, 'type' ) ) ) );
	}
}
