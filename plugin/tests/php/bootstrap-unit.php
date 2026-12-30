<?php
/**
 * Unit tests run without WordPress: only classes that do not need it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );

require_once dirname( __DIR__, 3 ) . '/vendor/autoload.php';

/**
 * Texts stay as they are.
 *
 * @param string $text Text.
 */
function __( string $text ): string {
	return $text;
}
