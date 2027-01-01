<?php
/**
 * Shows a video or a recording.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A file gets the player of the browser, an address of a big service its own.
 */
final class MediaPlayer {

	/**
	 * Finished HTML. Empty when nobody knows the address.
	 *
	 * @param int    $article_id Article it belongs to.
	 * @param string $source     Address of a file or a page.
	 * @param string $kind       "video" or "audio".
	 * @param string $poster     Picture until it starts.
	 */
	public static function render( int $article_id, string $source, string $kind = 'video', string $poster = '' ): string {
		if ( '' === $source ) {
			return '';
		}
		if ( 1 === preg_match( '~\.(mp3|m4a|ogg|wav|flac)(\?|$)~i', $source ) && ( 'audio' === $kind || 1 !== preg_match( '~\.ogg(\?|$)~i', $source ) ) ) {
			return '<audio controls preload="none" src="' . esc_url( $source ) . '"></audio>';
		}
		if ( 1 === preg_match( '~\.(mp4|m4v|webm|ogv|ogg|mov)(\?|$)~i', $source ) ) {
			return '<video controls playsinline preload="metadata" src="' . esc_url( $source ) . '"' . ( '' === $poster ? '' : ' poster="' . esc_url( $poster ) . '"' ) . '></video>';
		}
		// WordPress knows the big services and keeps their answer with the article.
		$embed          = $GLOBALS['wp_embed'];
		$before         = $embed->post_ID;
		$embed->post_ID = $article_id;
		$html           = (string) $embed->shortcode( array(), $source );
		$embed->post_ID = $before;
		return $html;
	}
}
