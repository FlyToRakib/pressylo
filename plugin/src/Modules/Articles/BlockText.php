<?php
/**
 * Makes blocks from ordinary text.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For articles that come from other programs. Only words, headings, lists,
 * quotes and links are kept: a picture or a frame of another website is not ours.
 */
final class BlockText {

	private const ALLOWED = array(
		'a'          => array( 'href' => true ),
		'p'          => array(),
		'br'         => array(),
		'strong'     => array(),
		'b'          => array(),
		'em'         => array(),
		'i'          => array(),
		'sub'        => array(),
		'sup'        => array(),
		'h1'         => array(),
		'h2'         => array(),
		'h3'         => array(),
		'h4'         => array(),
		'h5'         => array(),
		'h6'         => array(),
		'ul'         => array(),
		'ol'         => array(),
		'li'         => array(),
		'blockquote' => array(),
		'div'        => array(),
		'section'    => array(),
		'article'    => array(),
	);

	/**
	 * Content of an article.
	 *
	 * @param string $text HTML, or plain text with empty lines between paragraphs.
	 */
	public static function create( string $text ): string {
		$text = (string) preg_replace( array( '/<!--.*?-->/s', '/<(script|style|noscript|iframe|svg|form)\b.*?<\/\1>/si' ), '', strip_shortcodes( $text ) );
		if ( 1 !== preg_match( '/<(p|div|h[1-6]|ul|ol|blockquote)\b/i', $text ) ) {
			$text = wpautop( $text );
		}
		$text     = wp_kses( $text, self::ALLOWED );
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="UTF-8"><body>' . $text . '</body>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$body   = $document->getElementsByTagName( 'body' )->item( 0 );
		$blocks = array();
		if ( $body ) {
			// What is a comment here would be a block of WordPress.
			$comments = ( new DOMXPath( $document ) )->query( '//comment()' );
			foreach ( $comments ? iterator_to_array( $comments ) : array() as $comment ) {
				if ( ! $comment instanceof DOMNode ) {
					continue;
				}
				$comment->parentNode?->removeChild( $comment ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
			}
			self::read( $body, $blocks );
		}
		return implode( "\n\n", $blocks );
	}

	/**
	 * Goes through a part of the text.
	 *
	 * @param DOMNode      $parent_node Contains the parts.
	 * @param list<string> $blocks      Blocks so far.
	 */
	private static function read( DOMNode $parent_node, array &$blocks ): void {
		$loose = '';
		foreach ( $parent_node->childNodes as $node ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
			$name = strtolower( $node->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
			if ( ! in_array( $name, array( 'p', 'div', 'section', 'article', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote' ), true ) ) {
				$loose .= self::write( $node );
				continue;
			}
			self::add( $blocks, 'paragraph', 'p', $loose );
			$loose = '';
			switch ( $name ) {
				case 'div':
				case 'section':
				case 'article':
					self::read( $node, $blocks );
					break;
				case 'p':
					self::add( $blocks, 'paragraph', 'p', self::write_inside( $node ) );
					break;
				case 'ul':
				case 'ol':
					self::add_list( $blocks, $node, $name );
					break;
				case 'blockquote':
					$inside = array();
					self::read( $node, $inside );
					if ( $inside ) {
						$blocks[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . implode( "\n\n", $inside ) . "</blockquote>\n<!-- /wp:quote -->";
					}
					break;
				default:
					// The headline is the only heading of the first level.
					$level = min( 4, max( 2, (int) $name[1] ) );
					self::add( $blocks, 'heading' . ( 2 === $level ? '' : " {\"level\":{$level}}" ), "h{$level}", wp_strip_all_tags( self::write_inside( $node ) ), 'wp-block-heading' );
			}
		}
		self::add( $blocks, 'paragraph', 'p', $loose );
	}

	/**
	 * Adds a simple block, unless it is empty.
	 *
	 * @param list<string> $blocks Blocks so far.
	 * @param string       $name   Name of the block with its attributes.
	 * @param string       $tag    HTML element.
	 * @param string       $inside What is in it.
	 * @param string       $style  Its class.
	 */
	private static function add( array &$blocks, string $name, string $tag, string $inside, string $style = '' ): void {
		$inside = trim( (string) preg_replace( '/^(\s|&nbsp;|\x{00A0}|<br\s*\/?>)+|(\s|&nbsp;|\x{00A0}|<br\s*\/?>)+$/u', '', $inside ) );
		if ( '' !== trim( wp_strip_all_tags( $inside ) ) ) {
			$end      = strtok( $name, ' ' );
			$class    = '' === $style ? '' : " class=\"{$style}\"";
			$blocks[] = "<!-- wp:{$name} -->\n<{$tag}{$class}>{$inside}</{$tag}>\n<!-- /wp:{$end} -->";
		}
	}

	/**
	 * Adds a list. Lists inside of lists become one.
	 *
	 * @param list<string> $blocks Blocks so far.
	 * @param DOMNode      $node   The list.
	 * @param string       $name   "ul" or "ol".
	 */
	private static function add_list( array &$blocks, DOMNode $node, string $name ): void {
		$items = array();
		foreach ( $node instanceof DOMElement ? $node->getElementsByTagName( 'li' ) : array() as $item ) {
			$words = '';
			foreach ( $item->childNodes as $part ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
				$kind   = strtolower( $part->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
				$words .= match ( $kind ) {
					'ul', 'ol'                    => '',
					'p', 'div', 'h2', 'h3', 'h4'  => self::write_inside( $part ) . ' ',
					default                       => self::write( $part ),
				};
			}
			self::add( $items, 'list-item', 'li', $words );
		}
		if ( $items ) {
			$blocks[] = '<!-- wp:list' . ( 'ol' === $name ? ' {"ordered":true}' : '' ) . " -->\n<{$name} class=\"wp-block-list\">" . implode( "\n\n", $items ) . "</{$name}>\n<!-- /wp:list -->";
		}
	}

	/**
	 * A part as HTML.
	 *
	 * @param DOMNode $node The part.
	 */
	private static function write( DOMNode $node ): string {
		return (string) $node->ownerDocument?->saveHTML( $node ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
	}

	/**
	 * What is in a part, as HTML.
	 *
	 * @param DOMNode $node The part.
	 */
	private static function write_inside( DOMNode $node ): string {
		$text = '';
		foreach ( $node->childNodes as $part ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Name of PHP.
			$text .= self::write( $part );
		}
		return $text;
	}
}
