<?php
/**
 * What the engine throws: bad input, a font it cannot read, a limit passed.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One exception type, so a caller can catch the engine's failures apart
 * from its own.
 */
final class TextException extends \RuntimeException {
}
