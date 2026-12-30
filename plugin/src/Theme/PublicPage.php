<?php
/**
 * A page of the website that is not in WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example "/latest/". The module says what is on it, the theme how it looks.
 */
interface PublicPage {

	/**
	 * Its name. The theme shows it with the file "pressylo/{name}.php".
	 */
	public function get_key(): string;

	/**
	 * First part of its address, e.g. "latest".
	 */
	public function get_base(): string;

	/**
	 * What it shows.
	 *
	 * @param string $path Rest of the address, without "/" at both ends.
	 * @param int    $page Number of the page of a list.
	 * @return PublicPageView|null Null when there is no such page.
	 */
	public function open( string $path, int $page ): ?PublicPageView;
}
