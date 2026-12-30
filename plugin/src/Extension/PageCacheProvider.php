<?php
/**
 * A plugin that keeps finished pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One small adapter for each plugin. Add one with the action
 * "pressylo_register_page_cache_providers".
 */
interface PageCacheProvider extends Registrable {

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string;

	/**
	 * Whether the plugin keeps pages now.
	 */
	public function is_active(): bool;

	/**
	 * What stops it from working.
	 *
	 * @return string A sentence for the owner. Empty when all is well.
	 */
	public function find_problem(): string;

	/**
	 * Marks the page that is being made, so it can be cleared by its marks.
	 *
	 * @param list<string> $marks E.g. "pressylo-article-7".
	 */
	public function mark_page( array $marks ): void;

	/**
	 * How long the page that is being made may be kept.
	 *
	 * @param int $seconds Seconds.
	 */
	public function set_lifetime( int $seconds ): void;

	/**
	 * The page that is being made is never kept.
	 */
	public function keep_private(): void;

	/**
	 * Clears all pages with one of these marks.
	 *
	 * @param list<string> $marks Marks.
	 * @return bool False when the plugin knows no marks. Then addresses are cleared.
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
