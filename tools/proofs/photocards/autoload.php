<?php
/**
 * Loads the text engine without WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ );

spl_autoload_register(
	static function ( string $name ): void {
		if ( str_starts_with( $name, 'Pressylo\\Text\\' ) ) {
			require dirname( __DIR__, 3 ) . '/plugin/lib/text/src/' . str_replace( '\\', '/', substr( $name, 14 ) ) . '.php';
		}
	}
);
