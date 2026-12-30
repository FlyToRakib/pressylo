<?php
/**
 * An action was refused.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its message is written for people and safe to show.
 */
final class ActionException extends RuntimeException {

	/**
	 * A refusal.
	 *
	 * @param string               $error_code  For programs, e.g. "not_found".
	 * @param string               $message     For people.
	 * @param int                  $http_status Status of the answer.
	 * @param array<string, mixed> $details     More for the app, e.g. errors by field.
	 */
	public function __construct(
		public readonly string $error_code,
		string $message,
		public readonly int $http_status,
		public readonly array $details = array(),
	) {
		parent::__construct( $message );
	}

	/**
	 * The record does not exist, or the person may not know that it does.
	 */
	public static function not_found(): self {
		return new self( 'not_found', __( 'This was not found. It may have been removed, or you may not have access.', 'pressylo' ), 404 );
	}

	/**
	 * The input is wrong.
	 *
	 * @param array<string, string> $errors Message by field.
	 */
	public static function invalid_input( array $errors ): self {
		return new self( 'invalid_input', __( 'Please check the marked fields.', 'pressylo' ), 400, array( 'field_errors' => $errors ) );
	}

	/**
	 * Does one part of a larger work. A wrong field of the part gets its path,
	 * e.g. "bylines.0.email", so nobody looks at the wrong field.
	 *
	 * @template Result
	 * @param string             $path Path of the part.
	 * @param callable(): Result $work What to do.
	 * @return Result
	 * @throws ActionException The same refusal.
	 */
	public static function name_part( string $path, callable $work ): mixed {
		try {
			return $work();
		} catch ( ActionException $error ) {
			$fields = array();
			foreach ( $error->details['field_errors'] ?? array() as $name => $message ) {
				$fields[ "$path.$name" ] = $message;
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it was made.
			throw $fields ? self::invalid_input( $fields ) : $error;
		}
	}

	/**
	 * The person may not do this.
	 */
	public static function permission_denied(): self {
		return new self( 'permission_denied', __( 'You do not have permission to do this.', 'pressylo' ), 403 );
	}

	/**
	 * The person must confirm who they are.
	 */
	public static function step_up_required(): self {
		return new self( 'step_up_required', __( 'Please confirm that it is you.', 'pressylo' ), 403 );
	}

	/**
	 * The code of the second step is wrong.
	 */
	public static function wrong_code(): self {
		return new self( 'wrong_code', __( 'This code is not right.', 'pressylo' ), 400 );
	}

	/**
	 * Somebody asks too often.
	 *
	 * @param int $wait_seconds When it is allowed again.
	 */
	public static function too_many_requests( int $wait_seconds ): self {
		return new self( 'too_many_requests', __( 'Too many requests. Please wait a moment.', 'pressylo' ), 429, array( 'retry_after' => $wait_seconds ) );
	}
}
