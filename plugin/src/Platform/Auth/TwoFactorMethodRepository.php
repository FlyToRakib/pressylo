<?php
/**
 * Second steps of all users.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An app or email has one row. Each recovery code has its own.
 */
final class TwoFactorMethodRepository {

	private const SECRET_PURPOSE = 'two_factor_methods.secret';

	/**
	 * What is needed.
	 *
	 * @param Database  $database  The database.
	 * @param Encryptor $encryptor Protects secrets.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * Kinds that a user has set up completely.
	 *
	 * @param int $user_id WordPress user.
	 * @return array<string, int> How many of each kind.
	 */
	public function count_by_type( int $user_id ): array {
		$rows   = $this->database->select_rows( 'SELECT method_type, COUNT(*) AS method_count FROM %i WHERE user_id = %d AND confirmed_at IS NOT NULL GROUP BY method_type', array( $this->get_table(), $user_id ) );
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ (string) $row['method_type'] ] = (int) $row['method_count'];
		}
		return $counts;
	}

	/**
	 * Begins to set up a method. It does not count before it is confirmed.
	 *
	 * @param int                 $user_id WordPress user.
	 * @param TwoFactorMethodType $type    Kind.
	 * @param string              $secret  Secret of the app, or empty.
	 */
	public function begin( int $user_id, TwoFactorMethodType $type, string $secret ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND method_type = %s AND confirmed_at IS NULL', array( $this->get_table(), $user_id, $type->value ) );
		$this->database->insert(
			'two_factor_methods',
			array(
				'user_id'          => $user_id,
				'method_type'      => $type->value,
				'secret_encrypted' => '' === $secret ? '' : $this->encryptor->encrypt( $secret, self::SECRET_PURPOSE ),
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
			)
		);
	}

	/**
	 * Finishes the setup. An older one of the same kind is replaced.
	 *
	 * @param int                 $user_id WordPress user.
	 * @param TwoFactorMethodType $type    Kind.
	 */
	public function confirm( int $user_id, TwoFactorMethodType $type ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND method_type = %s AND confirmed_at IS NOT NULL', array( $this->get_table(), $user_id, $type->value ) );
		$this->database->execute( 'UPDATE %i SET confirmed_at = %s WHERE user_id = %d AND method_type = %s', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $user_id, $type->value ) );
	}

	/**
	 * Checks a code of an app. Each code works once.
	 *
	 * @param int    $user_id      WordPress user.
	 * @param string $code         Six digits.
	 * @param bool   $is_confirmed False while the app is being set up.
	 */
	public function take_app_code( int $user_id, string $code, bool $is_confirmed = true ): bool {
		$row  = $this->database->select_row(
			'SELECT id, secret_encrypted FROM %i WHERE user_id = %d AND method_type = %s AND confirmed_at IS ' . ( $is_confirmed ? 'NOT NULL' : 'NULL' ),
			array( $this->get_table(), $user_id, TwoFactorMethodType::AuthenticatorApp->value )
		);
		$step = $row ? TimeBasedCode::find_step( $this->encryptor->decrypt( (string) $row['secret_encrypted'], self::SECRET_PURPOSE ), $code, time() ) : null;
		return $row && null !== $step && 1 === $this->database->execute( 'UPDATE %i SET last_time_step = %d WHERE id = %d AND last_time_step < %d', array( $this->get_table(), $step, (int) $row['id'], $step ) );
	}

	/**
	 * Replaces all recovery codes.
	 *
	 * @param int          $user_id WordPress user.
	 * @param list<string> $codes   New codes.
	 */
	public function save_recovery_codes( int $user_id, array $codes ): void {
		$type = TwoFactorMethodType::RecoveryCode->value;
		$now  = gmdate( 'Y-m-d H:i:s' );
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND method_type = %s', array( $this->get_table(), $user_id, $type ) );
		$this->database->insert_many(
			'two_factor_methods',
			array_map(
				fn( string $code ): array => array(
					'user_id'      => $user_id,
					'method_type'  => $type,
					'code_hash'    => $this->hash_code( $user_id, $code ),
					'confirmed_at' => $now,
					'created_at'   => $now,
				),
				$codes
			)
		);
	}

	/**
	 * Uses a recovery code. Of two requests in the same moment only one succeeds.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $code    What was typed.
	 */
	public function take_recovery_code( int $user_id, string $code ): bool {
		return 1 === $this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND method_type = %s AND code_hash = %s', array( $this->get_table(), $user_id, TwoFactorMethodType::RecoveryCode->value, $this->hash_code( $user_id, $code ) ) );
	}

	/**
	 * Removes one kind, or all.
	 *
	 * @param int                      $user_id WordPress user.
	 * @param TwoFactorMethodType|null $type    Kind, or null.
	 * @return int How many rows.
	 */
	public function delete( int $user_id, ?TwoFactorMethodType $type = null ): int {
		return $type
			? $this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND method_type = %s', array( $this->get_table(), $user_id, $type->value ) )
			: $this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * What is stored of a recovery code.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $code    The code.
	 */
	private function hash_code( int $user_id, string $code ): string {
		return $this->encryptor->hash_for_search( $user_id . '|' . RecoveryCodes::normalize( $code ), 'two_factor_methods.code' );
	}

	/**
	 * Full name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'two_factor_methods' );
	}
}
