<?php
/**
 * A post was not made.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its message is for people and safe to show.
 */
final class SocialException extends RuntimeException {

	/**
	 * A problem.
	 *
	 * @param string $message       What a person reads.
	 * @param int    $wait_seconds  When it may be tried again. 0 for never.
	 * @param bool   $needs_account Whether the account must be connected again.
	 */
	public function __construct( string $message, public readonly int $wait_seconds = 0, public readonly bool $needs_account = false ) {
		parent::__construct( $message );
	}

	/**
	 * The network has not answered a post. It may be there or not.
	 */
	public static function unknown(): self {
		return new self( esc_html__( 'The network did not answer. Please look there first, because the post may exist already.', 'pressylo' ) );
	}

	/**
	 * The keys do not work any more.
	 *
	 * @param string $detail What the network says.
	 */
	public static function needs_account( string $detail = '' ): self {
		return new self( trim( esc_html__( 'The network does not accept the keys any more. Connect the account again.', 'pressylo' ) . ' ' . esc_html( $detail ) ), 0, true );
	}
}
