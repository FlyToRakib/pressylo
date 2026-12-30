<?php
/**
 * Where articles come from.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A password of an outside service is stored encrypted.
 */
final class ImportSourceRepository extends Repository {

	/**
	 * All of them. There are only few.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_all(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i ORDER BY name, id LIMIT 200', array( $this->get_full_table_name() ) ) );
	}

	/**
	 * The source that belongs to a key.
	 *
	 * @param int $api_key_id The key.
	 * @return array<string, mixed>|null
	 */
	public function find_by_key( int $api_key_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE api_key_id = %d', array( $this->get_full_table_name(), $api_key_id ) );
		return $row && $api_key_id > 0 ? $this->convert_row( $row ) : null;
	}

	/**
	 * Sources that must be asked now.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_due(): array {
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows( "SELECT * FROM %i WHERE status = 'active' AND next_run_at <= %s ORDER BY next_run_at LIMIT 20", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ) ) )
		);
	}

	/**
	 * Remembers a visit. Not a change that anybody has made.
	 *
	 * @param int    $id      The source.
	 * @param string $next    Moment of the next visit.
	 * @param string $problem What went wrong, or empty.
	 */
	public function save_visit( int $id, string $next, string $problem ): void {
		$this->database->execute(
			'UPDATE %i SET last_run_at = %s, next_run_at = %s, last_problem = %s, failure_count = ' . ( '' === $problem ? '0' : 'failure_count + 1' ) . ' WHERE id = %d',
			array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $next, mb_substr( $problem, 0, 300 ), $id )
		);
	}

	/**
	 * The newest state, and nobody else can change it until the transaction ends.
	 *
	 * @param int $id The source.
	 * @return array<string, mixed>|null
	 */
	public function lock( int $id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE id = %d FOR UPDATE', array( $this->get_full_table_name(), $id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Ends publishing without a person.
	 *
	 * @param int $id The source. 0 for all.
	 * @return int How many were stopped.
	 */
	public function stop( int $id ): int {
		return $this->database->execute(
			'UPDATE %i SET is_trusted = 0, trusted_by = 0, updated_at = %s, lock_version = lock_version + 1 WHERE is_trusted = 1' . ( $id ? ' AND id = %d' : '' ),
			array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), ...( $id ? array( $id ) : array() ) )
		);
	}

	/**
	 * Deletes one with the list of what came from it. Articles stay.
	 *
	 * @param int $id The source.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE source_id = %d', array( $this->database->get_table( 'imported_items' ), $id ) );
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'import_sources';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                       => 'int',
			'name'                     => 'text',
			'source_type'              => 'text',
			'url'                      => 'text',
			'secret_encrypted'         => 'text',
			'api_key_id'               => 'int',
			'rules'                    => 'json',
			'rights'                   => 'text',
			'result_mode'              => 'text',
			'is_indexed_before_review' => 'bool',
			'is_trusted'               => 'bool',
			'trusted_by'               => 'int',
			'hourly_limit'             => 'int',
			'daily_limit'              => 'int',
			'minutes_between'          => 'int',
			'next_run_at'              => 'text',
			'last_run_at'              => 'text',
			'last_problem'             => 'text',
			'failure_count'            => 'int',
			'status'                   => 'text',
			'created_at'               => 'text',
			'created_by'               => 'int',
			'updated_at'               => 'text',
			'lock_version'             => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(120) NOT NULL,
				source_type varchar(10) NOT NULL,
				url varchar(1000) NOT NULL,
				secret_encrypted text NOT NULL,
				api_key_id bigint(20) unsigned NOT NULL,
				rules text NOT NULL,
				rights varchar(20) NOT NULL,
				result_mode varchar(10) NOT NULL,
				is_indexed_before_review tinyint(1) NOT NULL,
				is_trusted tinyint(1) NOT NULL,
				trusted_by bigint(20) unsigned NOT NULL,
				hourly_limit int(10) unsigned NOT NULL,
				daily_limit int(10) unsigned NOT NULL,
				minutes_between int(10) unsigned NOT NULL,
				next_run_at datetime NULL,
				last_run_at datetime NULL,
				last_problem varchar(300) NOT NULL,
				failure_count int(10) unsigned NOT NULL,
				status varchar(10) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY status_next (status,next_run_at),
				KEY api_key_id (api_key_id)';
	}
}
