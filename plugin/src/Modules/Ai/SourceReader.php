<?php
/**
 * Reads the pages that an article is based on.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Through our one safe client: no private networks, and not too much.
 */
final class SourceReader {

	private const MOST_BYTES   = 3 * MB_IN_BYTES;
	private const MOST_LETTERS = 20_000;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Fetches pages.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * Text of a page.
	 *
	 * @param string $url Its address.
	 * @return array{title: string, text: string} Empty when it could not be read.
	 */
	public function read( string $url ): array {
		$nothing = array(
			'title' => '',
			'text'  => '',
		);
		try {
			$answer = $this->client->request( 'source_' . md5( (string) wp_parse_url( $url, PHP_URL_HOST ) ), 'GET', $url, array( 'Accept' => 'text/html, text/plain' ), most_bytes: self::MOST_BYTES );
		} catch ( OutsideRequestException ) {
			return $nothing;
		}
		$kind = $answer['headers']['content-type'] ?? 'text/html';
		if ( 200 !== $answer['status'] || ! str_starts_with( $kind, 'text/' ) ) {
			return $nothing;
		}
		$page  = (string) wp_check_invalid_utf8( $answer['body'], true );
		$title = 1 === preg_match( '/<title[^>]*>(.*?)<\/title>/si', $page, $found ) ? $found[1] : '';
		$parts = 1 === preg_match( '/<article\b.*<\/article>/si', $page, $found ) ? $found[0] : $page;
		$parts = (string) preg_replace( '/<(head|nav|header|footer|aside|form|noscript|svg|iframe)\b.*?<\/\1>/si', ' ', $parts );
		return array(
			'title' => AiText::shorten( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 200 ),
			'text'  => mb_substr( ArticleMaterial::write_plain( $parts ), 0, self::MOST_LETTERS ),
		);
	}
}
