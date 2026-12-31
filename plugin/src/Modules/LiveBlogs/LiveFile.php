<?php
/**
 * The small file that browsers of readers look at.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Platform\Data\PublicFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The web server gives it out without PHP, so thousands of readers of a live
 * blog do not load WordPress. Where no file can be written, REST answers.
 */
final class LiveFile {

	/**
	 * What is needed.
	 *
	 * @param PublicFiles $files Writes it.
	 */
	public function __construct( private readonly PublicFiles $files ) {
	}

	/**
	 * Where browsers find it.
	 *
	 * @param string $public_key Key of the live blog.
	 */
	public function get_url( string $public_key ): string {
		$url = $this->files->get_url( "live-{$public_key}" );
		return '' === $url ? rest_url( LiveBlogRoute::REST_NAMESPACE . "/live/{$public_key}" ) : $url;
	}

	/**
	 * Writes the file.
	 *
	 * @param string               $public_key Key of the live blog.
	 * @param array<string, mixed> $content    What browsers get.
	 */
	public function write( string $public_key, array $content ): void {
		$this->files->write( "live-{$public_key}", $content );
	}

	/**
	 * Takes the file away.
	 *
	 * @param string $public_key Key of the live blog.
	 */
	public function remove( string $public_key ): void {
		$this->files->remove( "live-{$public_key}" );
	}
}
