<?php
/**
 * Plain words of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For counting, searching and finding pictures. Never for showing.
 */
final class ArticleText {

	/**
	 * Attributes of blocks that name a file of the media library.
	 */
	private const FILE_ATTRIBUTES = array( 'id', 'mediaId', 'ids' );

	/**
	 * Blocks of WordPress and Pressylo that show files.
	 */
	private const FILE_BLOCKS = array( 'core/image', 'core/gallery', 'core/cover', 'core/media-text', 'core/video', 'core/audio', 'core/file' );

	/**
	 * Content without code and without comments of blocks.
	 *
	 * @param string $content Content of a post.
	 */
	public static function strip( string $content ): string {
		$text = preg_replace( array( '/<!--.*?-->/s', '/<(script|style)\b.*?<\/\1>/si', '/<\/(p|h[1-6]|li|td|th|figcaption|blockquote|div)>|<br\s*\/?>/i' ), array( '', '', ' ' ), strip_shortcodes( $content ) );
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Number of words, in every language that puts spaces between them.
	 *
	 * @param string $text Plain text.
	 */
	public static function count_words( string $text ): int {
		return (int) preg_match_all( '/[\p{L}\p{N}][\p{L}\p{M}\p{N}\x{200C}\x{200D}\'’-]*/u', $text );
	}

	/**
	 * Files of the media library in a content.
	 *
	 * @param string $content Content of a post.
	 * @return list<int>
	 */
	public static function find_files( string $content ): array {
		$ids = array();
		if ( preg_match_all( '/wp-image-(\d+)/', $content, $found ) ) {
			$ids = array_map( intval( ... ), $found[1] );
		}
		if ( has_blocks( $content ) ) {
			self::find_in_blocks( parse_blocks( $content ), $ids );
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Goes through blocks and those inside of them.
	 *
	 * @param array<int|string, array<string, mixed>> $blocks From WordPress.
	 * @param list<int>                               $ids    Files so far.
	 */
	private static function find_in_blocks( array $blocks, array &$ids ): void {
		foreach ( $blocks as $block ) {
			if ( in_array( $block['blockName'], self::FILE_BLOCKS, true ) || str_starts_with( (string) $block['blockName'], 'pressylo/' ) ) {
				foreach ( self::FILE_ATTRIBUTES as $name ) {
					foreach ( (array) ( $block['attrs'][ $name ] ?? array() ) as $id ) {
						if ( is_numeric( $id ) ) {
							$ids[] = (int) $id;
						}
					}
				}
			}
			self::find_in_blocks( $block['innerBlocks'] ?? array(), $ids );
		}
	}
}
