<?php
/**
 * A network that keeps finished pages near the readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add one with the action "pressylo_register_cdn_providers". Each function that
 * clears throws an OutsideRequestException when the network has not done it.
 */
interface CdnProvider extends Registrable {

	/**
	 * Name of the network.
	 */
	public function get_label(): string;

	/**
	 * Whether pages can be cleared there.
	 */
	public function is_connected(): bool;

	/**
	 * Clears all pages with one of these marks.
	 *
	 * @param list<string> $marks Marks, as sent in the header "Cache-Tag".
	 * @return bool False when marks cannot be used now. Then addresses are cleared.
	 */
	public function clear_marks( array $marks ): bool;

	/**
	 * Clears single pages.
	 *
	 * @param list<string> $addresses Full addresses.
	 */
	public function clear_addresses( array $addresses ): void;

	/**
	 * Clears everything.
	 */
	public function clear_all(): void;
}
