<?php
/**
 * A cache plugin that keeps pages as files.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Extension\PageCacheProvider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * These plugins know addresses, no marks. They keep pages for their own time.
 */
abstract class FilePageCache implements PageCacheProvider {

	/**
	 * Functions of the plugin that are needed.
	 *
	 * @return list<string>
	 */
	abstract protected function get_functions(): array;

	/**
	 * Clears one page.
	 *
	 * @param string $address Full address.
	 */
	abstract protected function clear_address( string $address ): void;

	/**
	 * What stops it from working.
	 */
	public function find_problem(): string {
		foreach ( $this->get_functions() as $function ) {
			if ( ! is_callable( $function ) ) {
				/* translators: %s: name of a plugin. */
				return sprintf( __( 'Pressylo cannot clear pages of %s, because the plugin has changed. Please report it to us.', 'pressylo' ), $this->get_label() );
			}
		}
		return '';
	}

	/**
	 * It knows no marks.
	 *
	 * @param list<string> $marks Not needed.
	 */
	public function mark_page( array $marks ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Part of the interface.
	}

	/**
	 * It has its own time.
	 *
	 * @param int $seconds Not needed.
	 */
	public function set_lifetime( int $seconds ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Part of the interface.
	}

	/**
	 * The constant DONOTCACHEPAGE, set before, is enough.
	 */
	public function keep_private(): void {
	}

	/**
	 * It knows no marks.
	 *
	 * @param list<string> $marks Not needed.
	 */
	public function clear_marks( array $marks ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Part of the interface.
		return false;
	}

	/**
	 * Clears single pages.
	 *
	 * @param list<string> $addresses Full addresses.
	 */
	public function clear_addresses( array $addresses ): void {
		array_walk( $addresses, $this->clear_address( ... ) );
	}

	/**
	 * Calls a function of the plugin, if it is still there.
	 *
	 * @param string $function Its name.
	 * @param mixed  ...$values What it gets.
	 */
	protected static function call( string $function, mixed ...$values ): void {
		if ( is_callable( $function ) ) {
			$function( ...$values );
		}
	}
}
