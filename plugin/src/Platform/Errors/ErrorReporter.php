<?php
/**
 * Remembers errors under a reference number.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Errors;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\DatabaseException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The person sees only the number. The place of the error is kept for
 * administrators. The message is not, because it may contain personal data.
 */
final class ErrorReporter {

	private const OPTION       = 'pressylo_recent_errors';
	private const MOST_ENTRIES = 50;

	/**
	 * The database.
	 *
	 * @param Database $database Tells whether a transaction is open.
	 */
	public function __construct( private readonly Database $database ) {
		$database->set_error_reporter(
			function ( Throwable $error ): void {
				$this->report( $error, 'after_transaction' );
			}
		);
	}

	/**
	 * Remembers an error.
	 *
	 * @param Throwable $error What happened.
	 * @param string    $place For example the name of the action.
	 * @return string Reference number, e.g. "7F3A-91C2".
	 */
	public function report( Throwable $error, string $place ): string {
		$reference = strtoupper( substr( chunk_split( bin2hex( random_bytes( 4 ) ), 4, '-' ), 0, 9 ) );
		$entry     = array(
			'reference'   => $reference,
			'happened_at' => gmdate( 'Y-m-d H:i:s' ),
			'place'       => $place,
			'error'       => $error::class . ( $error instanceof DatabaseException ? " {$error->error_number}" : '' ),
			'file'        => str_replace( wp_normalize_path( WP_PLUGIN_DIR ) . '/', '', wp_normalize_path( $error->getFile() ) ) . ":{$error->getLine()}",
		);
		$save      = static function () use ( $entry ): void {
			$entries = get_option( self::OPTION, array() );
			$entries = is_array( $entries ) ? $entries : array();
			update_option( self::OPTION, array_slice( array( $entry, ...$entries ), 0, self::MOST_ENTRIES ), false );
		};
		$this->database->after_commit( $save );
		$this->database->after_rollback( $save );
		return $reference;
	}

	/**
	 * The latest errors, newest first.
	 *
	 * @return list<array{reference: string, happened_at: string, place: string, error: string, file: string}>
	 */
	public function get_recent(): array {
		$entries = get_option( self::OPTION, array() );
		return is_array( $entries ) ? array_values( $entries ) : array();
	}
}
