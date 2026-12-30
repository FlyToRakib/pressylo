<?php
/**
 * Who sends this request.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Rest;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Usually the person who is signed in. A program with a key of its own is
 * remembered here, and only for requests to our routes.
 */
final class RequestCaller {

	/**
	 * The program, when it is one.
	 *
	 * @var Actor|null
	 */
	private ?Actor $program = null;

	/**
	 * Remembers the program that was recognised by its key.
	 *
	 * @param Actor|null $program The program. Null when its request is over.
	 */
	public function set_program( ?Actor $program ): void {
		$this->program = $program;
	}

	/**
	 * Whether it is a program.
	 */
	public function is_program(): bool {
		return null !== $this->program;
	}

	/**
	 * Who is asking.
	 */
	public function get(): Actor {
		return $this->program ?? Actor::from_request( Surface::Newsroom );
	}
}
