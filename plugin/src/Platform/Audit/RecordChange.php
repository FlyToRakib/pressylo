<?php
/**
 * What was done to one record.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Becomes one entry of the audit log.
 */
final readonly class RecordChange {

	/**
	 * Everybody who reads the log sees that these fields changed, but not their
	 * values.
	 */
	private const PROTECTED_FIELDS = '/_(encrypted|hash)$|^(password|secret|token|email|phone|address)/';

	/**
	 * Columns that say nothing.
	 */
	private const TECHNICAL_FIELDS = array( 'updated_at', 'lock_version', 'created_at', 'created_by', 'id' );

	private const MOST_LENGTH = 200;

	/**
	 * A change.
	 *
	 * @param string                               $record_type  Kind of record, e.g. "article".
	 * @param int                                  $record_id    Its id. 0 when it has none.
	 * @param string                               $record_label What it is called now, so the entry stays readable when it is gone.
	 * @param array<string, array{mixed, mixed}>   $changes      Old and new value by field.
	 * @param string                               $reason       Why, in the words of the person.
	 * @param int                                  $revision_id  Saved version of a long text. 0 for none.
	 */
	private function __construct(
		public string $record_type,
		public int $record_id,
		public string $record_label,
		public array $changes,
		public string $reason,
		public int $revision_id,
	) {
	}

	/**
	 * A record was made, changed or removed. Only what is really different is kept.
	 *
	 * @param string               $record_type  Kind of record.
	 * @param int                  $record_id    Its id.
	 * @param string               $record_label What it is called.
	 * @param array<string, mixed> $before       Old values. Empty for a new record.
	 * @param array<string, mixed> $after        New values. Empty for a removed record.
	 * @param string               $reason       Why.
	 * @param int                  $revision_id  Saved version of a long text.
	 */
	public static function create( string $record_type, int $record_id, string $record_label, array $before, array $after, string $reason = '', int $revision_id = 0 ): self {
		$changes = array();
		foreach ( $after + $before as $field => $unused ) {
			$old = $before[ $field ] ?? null;
			$new = $after[ $field ] ?? null;
			if ( $old === $new || in_array( $field, self::TECHNICAL_FIELDS, true ) ) {
				continue;
			}
			$is_protected      = 1 === preg_match( self::PROTECTED_FIELDS, $field );
			$changes[ $field ] = $is_protected ? array( null === $old ? null : '***', null === $new ? null : '***' ) : array( self::shorten( $old ), self::shorten( $new ) );
		}
		return new self( $record_type, $record_id, mb_substr( $record_label, 0, 190 ), $changes, mb_substr( $reason, 0, 500 ), $revision_id );
	}

	/**
	 * Protected data was looked at or taken away.
	 *
	 * @param string $record_type  Kind of record.
	 * @param int    $record_id    Its id.
	 * @param string $record_label What it is called.
	 */
	public static function viewed( string $record_type, int $record_id, string $record_label ): self {
		return new self( $record_type, $record_id, mb_substr( $record_label, 0, 190 ), array(), '', 0 );
	}

	/**
	 * A value that fits into a line.
	 *
	 * @param mixed $value Any value.
	 */
	private static function shorten( mixed $value ): mixed {
		if ( is_array( $value ) || is_object( $value ) ) {
			$value = (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		return is_string( $value ) && mb_strlen( $value ) > self::MOST_LENGTH ? mb_substr( $value, 0, self::MOST_LENGTH - 1 ) . '…' : $value;
	}
}
