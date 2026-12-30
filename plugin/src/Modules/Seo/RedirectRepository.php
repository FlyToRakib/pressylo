<?php
/**
 * Old addresses, and addresses that readers did not find.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each address stands here only once.
 */
final class RedirectRepository extends Repository {

	/**
	 * The entry of an address.
	 *
	 * @param string $path The address without the domain.
	 * @return array<string, mixed>|null
	 */
	public function find_by_path( string $path ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE path_hash = %s', array( $this->get_full_table_name(), hash( 'sha256', $path ) ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Entries that lead to an address.
	 *
	 * @param string $path   The address without the domain.
	 * @param string $target Where they lead from now on.
	 */
	public function move_targets( string $path, string $target ): void {
		$this->database->execute( 'UPDATE %i SET target = %s, lock_version = lock_version + 1 WHERE target IN ( %s, %s ) AND is_missing = 0', array( $this->get_full_table_name(), $target, $path, "{$path}/" ) );
	}

	/**
	 * Counts a visit.
	 *
	 * @param int $id The entry.
	 */
	public function count_hit( int $id ): void {
		$this->database->execute( 'UPDATE %i SET hit_count = hit_count + 1, last_hit_at = %s WHERE id = %d', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * Remembers an address that was not found.
	 *
	 * @param string $path The address without the domain.
	 */
	public function add_missing( string $path ): void {
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->database->execute(
			"INSERT INTO %i ( path_hash, path, target, status_code, hit_count, is_missing, last_hit_at, created_at, created_by, updated_at, lock_version ) VALUES ( %s, %s, '', 404, 1, 1, %s, %s, 0, %s, 1 ) ON DUPLICATE KEY UPDATE hit_count = hit_count + 1, last_hit_at = VALUES( last_hit_at )",
			array( $this->get_full_table_name(), hash( 'sha256', $path ), $path, $now, $now, $now )
		);
	}

	/**
	 * Takes an entry away.
	 *
	 * @param string $path         The address without the domain.
	 * @param bool   $only_removed Only when it was written by the system because an article is gone.
	 */
	public function forget( string $path, bool $only_removed = false ): void {
		$this->database->execute( 'DELETE FROM %i WHERE path_hash = %s' . ( $only_removed ? ' AND status_code = 410 AND created_by = 0' : '' ), array( $this->get_full_table_name(), hash( 'sha256', $path ) ) );
	}

	/**
	 * Keeps only the missing addresses that matter most.
	 *
	 * @param int $most How many are kept.
	 */
	public function keep_missing( int $most ): void {
		$table = $this->get_full_table_name();
		$this->database->execute( 'DELETE FROM %i WHERE is_missing = 1 AND last_hit_at < %s', array( $table, gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS ) ) );
		$hits = $this->database->select_value( 'SELECT hit_count FROM %i WHERE is_missing = 1 ORDER BY hit_count DESC LIMIT 1 OFFSET %d', array( $table, $most ) );
		if ( null !== $hits ) {
			$count = (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE is_missing = 1', array( $table ) );
			$this->database->execute( 'DELETE FROM %i WHERE is_missing = 1 ORDER BY hit_count, last_hit_at LIMIT %d', array( $table, $count - $most ) );
		}
	}

	/**
	 * How many there are.
	 *
	 * @param bool $is_missing Missing addresses, or old ones that lead somewhere.
	 */
	public function count_kind( bool $is_missing ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE is_missing = %d', array( $this->get_full_table_name(), $is_missing ? 1 : 0 ) );
	}

	/**
	 * Filters.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'is_missing' => 'is_missing' );
	}

	/**
	 * Search in both addresses.
	 *
	 * @param string       $filter     Name of the filter.
	 * @param mixed        $wanted     What is wanted.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool {
		global $wpdb;
		if ( 'search' !== $filter ) {
			return false;
		}
		$text         = '%' . $wpdb->esc_like( trim( (string) $wanted ) ) . '%';
		$conditions[] = '( path LIKE %s OR target LIKE %s )';
		array_push( $values, $text, $text );
		return true;
	}

	/**
	 * Orders.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'created_at' => 'id',
			'hit_count'  => 'hit_count',
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'redirects';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'path_hash'    => 'text',
			'path'         => 'text',
			'target'       => 'text',
			'status_code'  => 'int',
			'hit_count'    => 'int',
			'is_missing'   => 'bool',
			'last_hit_at'  => 'text',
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
				path_hash char(64) NOT NULL,
				path varchar(500) NOT NULL,
				target varchar(2000) NOT NULL,
				status_code smallint(5) unsigned NOT NULL,
				hit_count int(10) unsigned NOT NULL,
				is_missing tinyint(1) NOT NULL,
				last_hit_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY path_hash (path_hash),
				KEY missing_hits (is_missing,hit_count),
				KEY missing_last (is_missing,last_hit_at)';
	}
}
