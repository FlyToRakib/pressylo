<?php
/**
 * Reads feeds.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Modules\Seo\Feeds;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RSS and Atom, with the reader that WordPress brings along.
 */
final class FeedReader {

	private const MOST_ITEMS = 50;

	/**
	 * Entries of a feed.
	 *
	 * @param string $text Answer of the server.
	 * @return list<array<string, mixed>> Fields of ImportFields.
	 * @throws OutsideRequestException When it is no feed.
	 */
	public static function read( string $text ): array {
		// Feeds never need their own signs, and these can be used to read files or to fill the memory.
		if ( false !== stripos( $text, '<!ENTITY' ) ) {
			throw new OutsideRequestException( esc_html__( 'This is not a feed.', 'pressylo' ) );
		}
		require_once ABSPATH . 'wp-includes/class-simplepie.php';
		$feed = new \SimplePie\SimplePie();
		$feed->enable_cache( false );
		$feed->set_raw_data( $text );
		if ( ! $feed->init() || $feed->error() ) {
			throw new OutsideRequestException( esc_html__( 'This is not a feed.', 'pressylo' ) );
		}
		$list = array();
		foreach ( $feed->get_items( 0, self::MOST_ITEMS ) as $entry ) {
			$list[] = self::read_entry( $entry );
		}
		return $list;
	}

	/**
	 * One entry.
	 *
	 * @param \SimplePie\Item $entry From the feed.
	 * @return array<string, mixed>
	 */
	private static function read_entry( \SimplePie\Item $entry ): array {
		$url   = html_entity_decode( (string) $entry->get_permalink(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$body  = (string) $entry->get_content();
		$short = ArticleText::strip( (string) $entry->get_description( true ) );
		$time  = (int) $entry->get_date( 'U' );
		$words = array();
		foreach ( $entry->get_categories() ?? array() as $category ) {
			$words[] = ArticleText::strip( (string) $category->get_label() );
		}
		$data    = array(
			'external_id'  => mb_substr( (string) ( $entry->get_id() ?? $url ), 0, 500 ),
			'headline'     => mb_substr( ArticleText::strip( (string) $entry->get_title() ), 0, 300 ),
			'body'         => mb_substr( $body, 0, 500000 ),
			'standfirst'   => ArticleText::strip( $body ) === $short ? '' : mb_substr( $short, 0, 1000 ),
			'topics'       => array_slice( array_values( array_filter( $words ) ), 0, 20 ),
			'author_name'  => mb_substr( ArticleText::strip( (string) $entry->get_author()?->get_name() ), 0, 190 ),
			'original_url' => mb_substr( $url, 0, 1000 ),
		);
		$picture = self::find_picture( $entry );
		return $data + ( '' === $picture ? array() : array( 'image_url' => $picture ) ) + ( $time > 0 ? array( 'published_at' => gmdate( DATE_ATOM, $time ) ) : array() );
	}

	/**
	 * Address of the picture of an entry.
	 *
	 * @param \SimplePie\Item $entry From the feed.
	 */
	private static function find_picture( \SimplePie\Item $entry ): string {
		foreach ( $entry->get_enclosures() ?? array() as $file ) {
			$url = html_entity_decode( (string) $file->get_link(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( 'image' === $file->get_medium() || str_starts_with( (string) $file->get_type(), 'image/' ) || 1 === preg_match( '/\.(jpe?g|png|webp)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
				return mb_substr( $url, 0, 1000 );
			}
		}
		return '';
	}
}
