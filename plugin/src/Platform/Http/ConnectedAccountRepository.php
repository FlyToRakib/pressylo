<?php
/**
 * Accounts at other services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keys are encrypted. Nobody can read them again, only replace them.
 */
final class ConnectedAccountRepository extends Repository {

	public const PURPOSE   = 'connected_accounts';
	private const PATIENCE = 30;

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor Protects keys.
	 */
	public function __construct( Database $database, private readonly Encryptor $encryptor ) {
		parent::__construct( $database );
	}

	/**
	 * The account at a service that has only one.
	 *
	 * @param string $service Name of the service.
	 * @return array<string, mixed>|null
	 */
	public function find_for_service( string $service ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE service = %s ORDER BY id DESC LIMIT 1', array( $this->get_full_table_name(), $service ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Keys and names of an account.
	 *
	 * @param array<string, mixed> $row The account.
	 * @return array<string, mixed>
	 */
	public function read_credentials( array $row ): array {
		$values = json_decode( $this->encryptor->decrypt( $row['credentials_encrypted'], self::PURPOSE ), true );
		return is_array( $values ) ? $values : array();
	}

	/**
	 * Saves the only account at a service. An older one is replaced.
	 *
	 * @param string               $service     Name of the service.
	 * @param string               $name        Name that people see.
	 * @param array<string, mixed> $credentials Keys and names.
	 * @param int                  $user_id     Who connects it.
	 */
	public function replace( string $service, string $name, array $credentials, int $user_id ): int {
		$this->forget( $service );
		return $this->insert(
			array(
				'service'               => $service,
				'name'                  => mb_substr( $name, 0, 190 ),
				'credentials_encrypted' => $this->encryptor->encrypt( (string) wp_json_encode( $credentials ), self::PURPOSE ),
				'status'                => 'connected',
				'expires_at'            => null,
			),
			$user_id
		);
	}

	/**
	 * Accounts of a group of services.
	 *
	 * @param string $prefix How their names begin.
	 * @return list<array<string, mixed>>
	 */
	public function find_group( string $prefix ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE service LIKE %s ORDER BY id LIMIT 200', array( $this->get_full_table_name(), $this->database->escape_like( $prefix ) . '%' ) ) );
	}

	/**
	 * Adds an account at a service that may have several.
	 *
	 * @param string               $service     Name of the service.
	 * @param string               $name        Name that people see.
	 * @param array<string, mixed> $credentials Keys and names.
	 * @param int                  $user_id     Who connects it.
	 * @param string               $status      Its state.
	 * @param string|null          $expires_at  When its keys end.
	 */
	public function add( string $service, string $name, array $credentials, int $user_id, string $status, ?string $expires_at = null ): int {
		return $this->insert(
			array(
				'service'               => $service,
				'name'                  => mb_substr( $name, 0, 190 ),
				'credentials_encrypted' => $this->encryptor->encrypt( (string) wp_json_encode( $credentials ), self::PURPOSE ),
				'status'                => $status,
				'expires_at'            => $expires_at,
			),
			$user_id
		);
	}

	/**
	 * Changes an account.
	 *
	 * @param array<string, mixed> $row         The account.
	 * @param array<string, mixed> $credentials Keys and names.
	 * @param string               $status      Its state.
	 * @param string|null          $expires_at  When its keys end.
	 * @param string               $name        Name that people see.
	 */
	public function change( array $row, array $credentials, string $status, ?string $expires_at, string $name ): void {
		$this->update(
			$row['id'],
			array(
				'name'                  => mb_substr( $name, 0, 190 ),
				'credentials_encrypted' => $this->encryptor->encrypt( (string) wp_json_encode( $credentials ), self::PURPOSE ),
				'status'                => $status,
				'expires_at'            => $expires_at,
			),
			$row['lock_version']
		);
	}

	/**
	 * Changes only the state. The keys may not be readable any more.
	 *
	 * @param int    $id     The account.
	 * @param string $status Its state.
	 */
	public function set_status( int $id, string $status ): void {
		$this->database->update( $this->get_table_name(), array( 'status' => $status ), 'id = %d', array( $id ) );
	}

	/**
	 * Does something that only one process may do for an account.
	 *
	 * @template Result
	 *
	 * @global wpdb $wpdb Knows the name of the database.
	 *
	 * @param int                $id   The account.
	 * @param callable(): Result $work What to do.
	 * @return Result
	 * @throws OutsideRequestException When another process takes too long.
	 */
	public function run_alone( int $id, callable $work ): mixed {
		global $wpdb;
		// These names are the same for all databases of a server.
		$lock = 'pressylo_' . substr( hash( 'sha256', $wpdb->dbname . '|' . $this->get_full_table_name() . "|{$id}" ), 0, 40 );
		if ( '1' !== $this->database->select_value( 'SELECT GET_LOCK( %s, %d )', array( $lock, self::PATIENCE ) ) ) {
			throw new OutsideRequestException( esc_html__( 'This account is busy. It is tried again later.', 'pressylo' ) );
		}
		try {
			return $work();
		} finally {
			$this->database->select_value( 'SELECT RELEASE_LOCK( %s )', array( $lock ) );
		}
	}

	/**
	 * Removes one account.
	 *
	 * @param int $id The account.
	 */
	public function forget_one( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Removes all accounts at a service.
	 *
	 * @param string $service Name of the service.
	 */
	public function forget( string $service ): void {
		$this->database->execute( 'DELETE FROM %i WHERE service = %s', array( $this->get_full_table_name(), $service ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'connected_accounts';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                    => 'int',
			'service'               => 'text',
			'name'                  => 'text',
			'credentials_encrypted' => 'text',
			'status'                => 'text',
			'expires_at'            => 'text',
			'created_at'            => 'text',
			'created_by'            => 'int',
			'updated_at'            => 'text',
			'lock_version'          => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				service varchar(50) NOT NULL,
				name varchar(190) NOT NULL,
				credentials_encrypted longtext NOT NULL,
				status varchar(20) NOT NULL,
				expires_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY service_status (service, status)';
	}
}
