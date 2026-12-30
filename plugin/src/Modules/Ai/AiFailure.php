<?php
/**
 * An AI service did not do what we asked for.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The message is safe to show.
 */
final class AiFailure extends RuntimeException {

	/**
	 * What went wrong.
	 *
	 * @param string $message      What a person reads.
	 * @param bool   $is_temporary Whether trying again later can help.
	 * @param bool   $is_key_wrong Whether the service does not know the key.
	 */
	public function __construct( string $message, public readonly bool $is_temporary = false, public readonly bool $is_key_wrong = false ) {
		parent::__construct( $message );
	}
}
