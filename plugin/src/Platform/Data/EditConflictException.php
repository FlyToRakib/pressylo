<?php
/**
 * Somebody else changed the record.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries the current values, so both versions can be compared.
 */
final class EditConflictException extends RuntimeException {

	/**
	 * The record as it is now.
	 *
	 * @param array<string, mixed> $current_record Current values.
	 */
	public function __construct( public readonly array $current_record ) {
		parent::__construct( 'The record was changed by somebody else.' );
	}
}
