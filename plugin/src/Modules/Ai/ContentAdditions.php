<?php
/**
 * Adds key points and links to the text of an article, and takes them out again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use WP_HTML_Tag_Processor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * No word of the text itself is changed.
 */
final class ContentAdditions {

	private const BOX = 'pressylo/key-points';

	/**
	 * Whether there is a box with key points already.
	 *
	 * @param string $content Content of a post.
	 */
	public static function has_key_points( string $content ): bool {
		return str_contains( $content, '<!-- wp:' . self::BOX );
	}

	/**
	 * The box with key points.
	 *
	 * @param list<string> $points Short sentences.
	 */
	public static function write_key_points( array $points ): string {
		$items = implode( '', array_map( static fn( string $point ): string => "<!-- wp:list-item -->\n<li>" . esc_html( $point ) . "</li>\n<!-- /wp:list-item -->", $points ) );
		return '<!-- wp:' . self::BOX . " -->\n<div class=\"wp-block-pressylo-key-points\"><!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . esc_html__( 'Key points', 'pressylo' ) . "</h3>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul class=\"wp-block-list\">{$items}</ul>\n<!-- /wp:list --></div>\n<!-- /wp:" . self::BOX . ' -->';
	}

	/**
	 * Makes some words of a paragraph a link.
	 *
	 * @param string $content Content of a post.
	 * @param string $words   Words as they stand in the text.
	 * @param string $url     Where to.
	 * @return string The same content when the words do not stand in a paragraph.
	 */
	public static function add_link( string $content, string $words, string $url ): string {
		$words = esc_html( $words );
		$link  = self::write_link( $words, $url );
		if ( '' === $words || str_contains( $content, esc_url( $url ) ) ) {
			return $content;
		}
		$is_done = false;
		return (string) preg_replace_callback(
			'/<p\b[^>]*>.*?<\/p>/s',
			static function ( array $found ) use ( $words, $link, &$is_done ): string {
				$place = $is_done || str_contains( $found[0], '<a ' ) ? false : strpos( $found[0], $words );
				// Inside of a tag it would break the page.
				if ( false === $place || strrpos( substr( $found[0], 0, $place ), '<' ) > strrpos( substr( $found[0], 0, $place ), '>' ) ) {
					return $found[0];
				}
				$is_done = true;
				return substr_replace( $found[0], $link, $place, strlen( $words ) );
			},
			$content
		);
	}

	/**
	 * Takes the link away and leaves its words.
	 *
	 * @param string $content Content of a post.
	 * @param string $words   Its words.
	 * @param string $url     Where to.
	 */
	public static function remove_link( string $content, string $words, string $url ): string {
		return str_replace( self::write_link( esc_html( $words ), $url ), esc_html( $words ), $content );
	}

	/**
	 * A link.
	 *
	 * @param string $words Escaped words.
	 * @param string $url   Where to.
	 */
	private static function write_link( string $words, string $url ): string {
		return '<a href="' . esc_url( $url ) . "\">{$words}</a>";
	}

	/**
	 * Changes the description of a picture in the text.
	 *
	 * @param string $content  Content of a post.
	 * @param int    $image_id The picture.
	 * @param string $old      Its description now. Another one stays as it is.
	 * @param string $alt      The new one.
	 */
	public static function describe_picture( string $content, int $image_id, string $old, string $alt ): string {
		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( 'img' ) ) {
			if ( $tags->has_class( "wp-image-{$image_id}" ) && trim( (string) $tags->get_attribute( 'alt' ) ) === $old ) {
				$tags->set_attribute( 'alt', $alt );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * Pictures in the text that have no description.
	 *
	 * @param string $content Content of a post.
	 * @return list<int>
	 */
	public static function find_silent_pictures( string $content ): array {
		$ids  = array();
		$tags = new WP_HTML_Tag_Processor( $content );
		while ( $tags->next_tag( 'img' ) ) {
			if ( '' === trim( (string) $tags->get_attribute( 'alt' ) ) && 1 === preg_match( '/\bwp-image-(\d+)\b/', (string) $tags->get_attribute( 'class' ), $found ) ) {
				$ids[] = (int) $found[1];
			}
		}
		return array_values( array_unique( $ids ) );
	}
}
