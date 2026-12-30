<?php
/**
 * Ads between the paragraphs of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Theme\ThemeSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An ad stands only between two paragraphs, or before a heading. Never after a
 * heading, and never beside a quote, a list, a table or a picture.
 */
final class InlineAds {

	private const MARK = '<!--pressylo-ad-->';

	/**
	 * Without so many words after it, the ad after the text is enough.
	 */
	private const WORDS_AFTER = 50;

	/**
	 * What is needed.
	 *
	 * @param AdSettings       $settings Distances.
	 * @param AdPlacementRules $rules    Which page it is.
	 * @param AdSlotView       $view     Prints the place.
	 */
	public function __construct(
		private readonly AdSettings $settings,
		private readonly AdPlacementRules $rules,
		private readonly AdSlotView $view,
	) {
	}

	/**
	 * Marks the places, before WordPress prints the blocks.
	 *
	 * @param string $content Content of the article.
	 */
	public function mark( string $content ): string {
		if ( ! $this->is_article() || '' === $this->view->render( 'article_inline' ) ) {
			return $content;
		}
		$settings = $this->settings->read();
		return has_blocks( $content ) ? self::place( self::read_blocks( $content ), $settings ) : self::place( self::read_old_text( $content ), $settings );
	}

	/**
	 * Puts the ads in.
	 *
	 * @param string $content Finished text.
	 */
	public function fill( string $content ): string {
		if ( ! str_contains( $content, self::MARK ) ) {
			return $content;
		}
		return (string) preg_replace_callback( '/(?:<p>\\s*)?' . self::MARK . '(?:\\s*<\\/p>)?/', fn(): string => $this->view->render( 'article_inline' ), $content );
	}

	/**
	 * Adds the place after the text, for themes that do not know it.
	 *
	 * @param string $content Finished text.
	 */
	public function add_end( string $content ): string {
		return ThemeSupport::get_ad_slots() || ! $this->is_article() ? $content : $content . $this->view->render( 'article_end' );
	}

	/**
	 * Whether the text of the article itself is printed, not a text in a list.
	 */
	private function is_article(): bool {
		return is_singular( 'post' ) && in_the_loop() && is_main_query() && in_array( $this->rules->get_page()->kind, array( 'article', 'live_blog' ), true );
	}

	/**
	 * Finds the places.
	 *
	 * @param list<array{text: string, kind: string, words: int}> $parts    Parts of the text. "kind" is "paragraph", "heading" or "other".
	 * @param array<string, mixed>                                $settings Distances.
	 */
	private static function place( array $parts, array $settings ): string {
		$html       = '';
		$paragraphs = 0;
		$words      = 0;
		$count      = 0;
		$left       = array_sum( array_column( $parts, 'words' ) );
		foreach ( $parts as $number => $part ) {
			$html       .= $part['text'];
			$words      += $part['words'];
			$left       -= $part['words'];
			$paragraphs += 'paragraph' === $part['kind'] ? 1 : 0;
			$is_far      = 0 === $count ? $paragraphs >= $settings['paragraphs_before'] && $words >= $settings['words_before'] : $words >= $settings['words_between'];
			if ( $is_far && $count < $settings['most_in_article'] && $left >= self::WORDS_AFTER && 'paragraph' === $part['kind'] && 'other' !== $parts[ $number + 1 ]['kind'] ) {
				$html .= "\n\n" . self::MARK . "\n\n";
				$words = 0;
				++$count;
			}
		}
		return $html;
	}

	/**
	 * Parts of a text that was written with blocks.
	 *
	 * @param string $content Content of the article.
	 * @return list<array{text: string, kind: string, words: int}>
	 */
	private static function read_blocks( string $content ): array {
		$parts = array();
		foreach ( parse_blocks( $content ) as $block ) {
			$text = serialize_block( $block );
			if ( null === $block['blockName'] && '' === trim( $block['innerHTML'] ) ) {
				// Only the empty line between two blocks.
				continue;
			}
			$parts[] = array(
				'text'  => $text,
				'kind'  => array(
					'core/paragraph' => 'paragraph',
					'core/heading'   => 'heading',
				)[ $block['blockName'] ?? '' ] ?? 'other',
				'words' => ArticleText::count_words( ArticleText::strip( $text ) ),
			);
		}
		return $parts;
	}

	/**
	 * Parts of a text from before there were blocks.
	 *
	 * @param string $content Content of the article.
	 * @return list<array{text: string, kind: string, words: int}>
	 */
	private static function read_old_text( string $content ): array {
		$pieces = preg_split( '/(?<=<\\/p>)|(?<=<\\/h[2-6]>)|(?<=\\n)[ \\t\\r]*\\n/i', $content );
		$parts  = array();
		$depth  = 0;
		foreach ( is_array( $pieces ) ? $pieces : array( $content ) as $piece ) {
			$opened = (int) preg_match_all( '/<(?:blockquote|table|ul|ol|dl|div|figure|section|aside|pre|form)\\b/i', $piece );
			$closed = (int) preg_match_all( '/<\\/(?:blockquote|table|ul|ol|dl|div|figure|section|aside|pre|form)>/i', $piece );
			$words  = ArticleText::count_words( ArticleText::strip( $piece ) );
			$kind   = match ( true ) {
				$depth > 0 || $opened > 0 || $closed > 0 || str_contains( $piece, '[' ) || 1 === preg_match( '/<(?:img|iframe|video|audio)\\b/i', $piece ) => 'other',
				1 === preg_match( '/^\\s*<h[1-6]\\b/i', $piece ) => 'heading',
				default => 'paragraph',
			};
			$depth = max( 0, $depth + $opened - $closed );
			if ( 0 === $words && 'paragraph' === $kind && $parts ) {
				$last          = array_pop( $parts );
				$last['text'] .= $piece . "\n";
				$parts[]       = $last;
				continue;
			}
			$parts[] = array(
				'text'  => $piece . "\n",
				'kind'  => $kind,
				'words' => $words,
			);
		}
		return $parts;
	}
}
