<?php
/**
 * Answers a request with a file that is made by WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For files that programs read, such as sitemaps.
 */
final class TextAnswer {

	/**
	 * Sends it and ends the request.
	 *
	 * @param string $type    Kind of the content, such as "text/plain".
	 * @param string $text    The content. It is already safe for its kind.
	 * @param int    $seconds How long caches may keep it.
	 * @return never
	 */
	public static function send( string $type, string $text, int $seconds ): never {
		status_header( 200 );
		header( "Content-Type: {$type}; charset=utf-8" );
		header( "Cache-Control: public, max-age=0, s-maxage={$seconds}" );
		header( 'X-Content-Type-Options: nosniff' );
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value was made safe where it was put together.
		exit;
	}
}
