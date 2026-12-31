<?php
/**
 * Encrypts everything again after the key was replaced.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Pressylo\Platform\Push\PushKey;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In small portions. It runs again each day while an old key is there, and
 * removes the old key from the database one day after nothing needed it.
 */
final class RenewEncryptionJob extends BackgroundJob {

	public const KEY = 'platform.renew_encryption';

	private const ROWS       = 200;
	private const FILE_ROWS  = 5;
	private const COLUMN_END = '_encrypted';

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All tables with encrypted columns.
	 * @param EncryptionKey       $key        Old and new key.
	 * @param Encryptor           $encryptor  Encrypts.
	 * @param Database            $database   The database.
	 * @param SettingsRepository  $settings   Secrets among the settings.
	 * @param PushKey             $push_key   Key for push messages.
	 * @param ErrorReporter       $errors     Remembers what cannot be read.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly EncryptionKey $key,
		private readonly Encryptor $encryptor,
		private readonly Database $database,
		private readonly SettingsRepository $settings,
		private readonly PushKey $push_key,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Encrypt everything with the new key', 'pressylo' );
	}

	/**
	 * Settings first, then one table after the other.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$tables = array_values( $this->registries->encrypted_tables->get_all() );
		while ( ! $progress->must_pause() ) {
			$position = $progress->get_position() + array(
				'table' => -1,
				'after' => 0,
			);
			$table    = $tables[ max( 0, $position['table'] ) ] ?? null;
			if ( ! $table || ! $this->key->get_old_names() ) {
				$this->finish();
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $table, $position ): array {
					if ( $position['table'] < 0 ) {
						$this->encryptor->renew_fingerprint_key();
						$this->push_key->renew();
						$this->settings->renew_secrets();
						return array( array( 'table' => 0 ) + $position, 1 );
					}
					list( $last_id, $count ) = $this->renew_rows( $table, $position['after'] );
					return array(
						array(
							'table' => $position['table'] + ( 0 === $last_id ? 1 : 0 ),
							'after' => $last_id,
						),
						$count,
					);
				}
			);
		}
	}

	/**
	 * Some rows of a table. A damaged one stays as it is and does not stop the
	 * others. The old key then stays too, because something still needs it.
	 *
	 * @param EncryptedTable $table The table.
	 * @param int            $after Id of the last row that is done.
	 * @return array{0: int, 1: int} Id of the last row, 0 when none is left, and how many were looked at.
	 */
	private function renew_rows( EncryptedTable $table, int $after ): array {
		$rows  = $this->database->select_rows( 'SELECT * FROM %i WHERE id > %d ORDER BY id LIMIT %d FOR UPDATE', array( $this->database->get_table( $table->key ), $after, $table->renew ? self::FILE_ROWS : self::ROWS ) );
		$error = null;
		foreach ( $rows as $row ) {
			try {
				$this->renew_row( $table, $row );
			} catch ( EncryptionException | ActionException $problem ) {
				$error = $problem;
			}
		}
		if ( $error ) {
			$this->errors->report( $error, self::KEY . ": {$table->key}" );
		}
		return array( $rows ? (int) end( $rows )['id'] : 0, count( $rows ) );
	}

	/**
	 * One row of a table.
	 *
	 * @param EncryptedTable       $table The table.
	 * @param array<string, mixed> $row   The row.
	 */
	private function renew_row( EncryptedTable $table, array $row ): void {
		$changes = array();
		foreach ( $table->purposes as $column => $purpose ) {
			$value = $this->encryptor->renew( (string) $row[ $column ], $purpose );
			if ( $value !== $row[ $column ] ) {
				$changes[ $column ] = $value;
			}
		}
		if ( ! $changes ) {
			return;
		}
		if ( $table->renew ) {
			( $table->renew )( $row );
		}
		$this->database->update( $table->key, $changes, 'id = %d', array( (int) $row['id'] ) );
	}

	/**
	 * Looks whether something still needs an old key. A module that is switched
	 * off is not asked for its data, so its values are found here.
	 */
	private function finish(): void {
		foreach ( $this->key->get_old_names() as $name ) {
			if ( $this->is_needed( $name ) ) {
				return;
			}
		}
		$renewed_at = $this->key->get_renewed_at();
		if ( 0 === $renewed_at ) {
			$this->key->mark_as_renewed();
		} elseif ( $renewed_at < time() - DAY_IN_SECONDS + HOUR_IN_SECONDS ) {
			// By now no process has the old key in its memory.
			$this->key->delete_old();
		}
	}

	/**
	 * Whether there is a value with this key.
	 *
	 * @param string $key_name Name of an old key.
	 */
	private function is_needed( string $key_name ): bool {
		global $wpdb;
		$beginning = $this->database->escape_like( Encryptor::get_beginning( $key_name ) );
		$tables    = $this->database->get_table( 'x' );
		$columns   = $this->database->select_rows( 'SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s AND COLUMN_NAME LIKE %s', array( $this->database->escape_like( substr( $tables, 0, -1 ) ) . '%', '%' . $this->database->escape_like( self::COLUMN_END ) ) );
		foreach ( $columns as $column ) {
			if ( null !== $this->database->select_value( 'SELECT 1 FROM %i WHERE %i LIKE %s LIMIT 1', array( (string) $column['table_name'], (string) $column['column_name'], "{$beginning}%" ) ) ) {
				return true;
			}
		}
		return null !== $this->database->select_value( 'SELECT 1 FROM %i WHERE option_name LIKE %s AND option_value LIKE %s LIMIT 1', array( $wpdb->options, $this->database->escape_like( 'pressylo_' ) . '%', "%{$beginning}%" ) );
	}
}
