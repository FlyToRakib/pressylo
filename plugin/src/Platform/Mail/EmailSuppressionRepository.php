<?php
/**
 * Addresses that get no emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only fingerprints are kept, so the list tells nobody's address.
 */
final class EmailSuppressionRepository {

	public const BOUNCE    = 'bounce';
	public const COMPLAINT = 'complaint';
	public const LEFT      = 'left';

	private const TABLE   = 'email_suppressions';
	private const PURPOSE = 'email_address';

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor Makes fingerprints.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * Fingerprint of an address.
	 *
	 * @param string $address Email address.
	 */
	public function get_hash( string $address ): string {
		return $this->encryptor->hash_for_search( strtolower( trim( $address ) ), self::PURPOSE );
	}

	/**
	 * Whether nothing arrives at an address, or its owner has complained.
	 *
	 * @param string $address Email address.
	 */
	public function is_blocked( string $address ): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i WHERE address_hash = %s AND reason IN ( %s, %s ) LIMIT 1', array( $this->database->get_table( self::TABLE ), $this->get_hash( $address ), self::BOUNCE, self::COMPLAINT ) );
	}

	/**
	 * Remembers an address.
	 *
	 * @param string $address Email address.
	 * @param string $reason  One of the constants.
	 */
	public function add( string $address, string $reason ): void {
		$this->database->execute( 'INSERT IGNORE INTO %i ( address_hash, reason, created_at ) VALUES ( %s, %s, %s )', array( $this->database->get_table( self::TABLE ), $this->get_hash( $address ), $reason, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Forgets why an address was blocked.
	 *
	 * @param string $address Email address.
	 * @param string $reason  One of the constants.
	 */
	public function remove( string $address, string $reason ): void {
		$this->database->execute( 'DELETE FROM %i WHERE address_hash = %s AND reason = %s', array( $this->database->get_table( self::TABLE ), $this->get_hash( $address ), $reason ) );
	}

	/**
	 * The table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				address_hash char(64) NOT NULL,
				reason varchar(20) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY address_reason (address_hash,reason)';
	}
}
