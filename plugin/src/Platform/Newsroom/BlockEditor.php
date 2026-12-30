<?php
/**
 * The block editor of WordPress inside the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use WP_Block_Editor_Context;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its files are large, so only the screen of one article or page gets them.
 */
final class BlockEditor {

	/**
	 * Files of WordPress. Some names are a script, some a stylesheet, most both.
	 */
	public const FILES = array( 'wp-components', 'wp-block-editor', 'wp-block-editor-content', 'wp-edit-blocks', 'wp-block-library', 'wp-format-library', 'wp-media-utils', 'wp-api-fetch', 'pressylo-blocks' );

	/**
	 * Two fixed lines that WordPress writes into the frame of the text.
	 */
	private const KNOWN_SCRIPTS = array( 'window.frameElement._load()', 'document.currentScript.parentElement.remove()' );

	/**
	 * Which article or page is written on a screen.
	 *
	 * @param string $path Address below the Newsroom, e.g. "articles/12" or "pages/3".
	 * @return WP_Post|null Null when the screen has no editor.
	 */
	public function find_post( string $path ): ?WP_Post {
		if ( 1 !== preg_match( '~^(articles|pages)/([1-9][0-9]{0,18})$~D', $path, $found ) ) {
			return null;
		}
		$post = get_post( (int) $found[2] );
		return $post instanceof WP_Post && ( 'pages' === $found[1] ? 'page' : 'post' ) === $post->post_type && current_user_can( 'read_post', $post->ID ) ? $post : null;
	}

	/**
	 * What the editor may do, as WordPress decides it for wp-admin.
	 *
	 * @param WP_Post $article The article.
	 * @return array<string, mixed>
	 */
	public function get_settings( WP_Post $article ): array {
		$GLOBALS['post'] = $article; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The editor of WordPress and other plugins look there.
		return get_block_editor_settings( array(), new WP_Block_Editor_Context( array( 'post' => $article ) ) );
	}

	/**
	 * Permission for the known lines, for the security policy.
	 *
	 * @return list<string>
	 */
	public static function get_script_hashes(): array {
		return array_map(
			static fn( string $line ): string => "'sha256-" . base64_encode( hash( 'sha256', $line, true ) ) . "'", // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The policy wants it so.
			self::KNOWN_SCRIPTS
		);
	}
}
