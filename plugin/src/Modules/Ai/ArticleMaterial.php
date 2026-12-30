<?php
/**
 * What AI gets to read of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\ActionException;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Never notes, comments of the staff, or the names of accounts.
 */
final class ArticleMaterial {

	private const MOST_LETTERS = 60_000;

	/**
	 * What is needed.
	 *
	 * @param AiSettings $settings Decisions of the owner.
	 */
	public function __construct( private readonly AiSettings $settings ) {
	}

	/**
	 * An article as text.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 * @throws ActionException When it may not leave the house.
	 */
	public function read( WP_Post $post, array $row ): string {
		$this->check( $row );
		$text = self::write_plain( $post->post_content );
		if ( '' === $text && '' === trim( $post->post_title ) ) {
			throw new ActionException( 'ai_no_text', esc_html__( 'There is no text yet.', 'pressylo' ), 409 );
		}
		$parts = array_filter(
			array(
				'Headline'   => $post->post_title,
				'Standfirst' => $post->post_excerpt,
				'Place'      => $row['dateline'],
				'Text'       => "\n" . mb_substr( $text, 0, self::MOST_LETTERS ),
			),
			static fn( string $part ): bool => '' !== trim( $part )
		);
		return AiInstructions::mark( 'article', implode( "\n", array_map( static fn( string $name, string $part ): string => "{$name}: {$part}", array_keys( $parts ), $parts ) ) );
	}

	/**
	 * Whether an article may be sent to a service.
	 *
	 * @param array<string, mixed> $row Its row.
	 * @throws ActionException When not.
	 */
	public function check( array $row ): void {
		$is_held = null !== $row['embargo_until'] && $row['embargo_until'] > gmdate( 'Y-m-d H:i:s' );
		if ( $is_held && ! $this->settings->read( 'sends_embargoed' ) ) {
			throw new ActionException( 'ai_not_allowed', esc_html__( 'This article is under embargo. It is not sent to an AI service.', 'pressylo' ), 409 );
		}
	}

	/**
	 * Text with its paragraphs and headings.
	 *
	 * @param string $content Content of a post.
	 */
	public static function write_plain( string $content ): string {
		$text = (string) preg_replace(
			array( '/<!--.*?-->/s', '/<(script|style)\b.*?<\/\1>/si', '/<h[2-6][^>]*>/i', '/<li[^>]*>/i', '/<\/(p|h[1-6]|li|td|th|figcaption|blockquote|div)>|<br\s*\/?>/i' ),
			array( '', '', '## ', '- ', "\n" ),
			strip_shortcodes( $content )
		);
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( array( '/[ \t]+/u', '/\s*\n\s*/u' ), array( ' ', "\n" ), $text ) );
	}
}
