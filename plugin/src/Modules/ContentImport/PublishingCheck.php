<?php
/**
 * Decides whether an article may go online without a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cheap checks come first. What cannot be checked waits.
 */
final class PublishingCheck {

	private const LEAST_WORDS   = 60;
	private const MOST_COPIED   = 0.15;
	private const SAME_HEADLINE = 0.7;
	private const MOST_SOURCES  = 3;
	private const MOST_BYTES    = 2 * MB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $items  What was published before.
	 * @param Policy                 $policy Who may do what.
	 * @param HttpClient             $http   Reads the sources.
	 */
	public function __construct(
		private readonly ImportedItemRepository $items,
		private readonly Policy $policy,
		private readonly HttpClient $http,
	) {
	}

	/**
	 * Whether the source may publish now.
	 *
	 * @param array<string, mixed> $source The source, as it is now.
	 * @return string Why not, or empty.
	 */
	public function check_source( array $source ): string {
		if ( ! $source['is_trusted'] ) {
			return __( 'This source may not publish by itself.', 'pressylo' );
		}
		if ( ! $this->policy->can( ImportSources::get_actor( $source ), 'trust_import_sources' ) ) {
			return __( 'The person who allowed this source has no right for it any more.', 'pressylo' );
		}
		if ( $this->items->count_since( $source['id'], 'published_at', HOUR_IN_SECONDS ) >= $source['hourly_limit'] ) {
			return __( 'This source has reached its limit for one hour.', 'pressylo' );
		}
		if ( $this->items->count_since( $source['id'], 'published_at', DAY_IN_SECONDS ) >= $source['daily_limit'] ) {
			return __( 'This source has reached its limit for one day.', 'pressylo' );
		}
		return '';
	}

	/**
	 * Whether the article is good enough.
	 *
	 * @param array<string, mixed> $source     The source.
	 * @param array<string, mixed> $item       The item.
	 * @param string               $content    Text of the article.
	 * @param int                  $section_id Its section.
	 * @return string Why not, or empty.
	 */
	public function check_article( array $source, array $item, string $content, int $section_id ): string {
		$data    = $item['payload'];
		$text    = ArticleText::strip( $content );
		$sources = array_values( array_unique( array_filter( array( ...( $data['source_urls'] ?? array() ), $item['original_url'] ) ) ) );
		$is_ai   = ! empty( $data['is_ai_written'] );
		if ( '' === $item['title'] || 0 === $section_id ) {
			return '' === $item['title'] ? __( 'The headline is missing.', 'pressylo' ) : __( 'The section is missing.', 'pressylo' );
		}
		if ( ArticleText::count_words( $text ) < self::LEAST_WORDS ) {
			return __( 'The text is very short.', 'pressylo' );
		}
		if ( $this->is_known( $item ) ) {
			return __( 'We seem to have this story already.', 'pressylo' );
		}
		if ( ! $sources ) {
			return __( 'It does not say where the facts come from.', 'pressylo' );
		}
		$words = "{$item['title']} " . ( $data['standfirst'] ?? '' ) . " {$text}";
		$found = SensitiveWords::find( $words );
		if ( '' !== $found ) {
			/* translators: %s: a word such as "election". */
			return sprintf( __( 'A person must read this, because of the word "%s".', 'pressylo' ), $found );
		}
		if ( $is_ai ) {
			$problem = self::ask_ai( $words );
			return '' === $problem ? $this->check_copies( $content, $sources ) : $problem;
		}
		return '';
	}

	/**
	 * Whether the same story is online.
	 *
	 * @param array<string, mixed> $item The item.
	 */
	private function is_known( array $item ): bool {
		if ( $this->items->is_address_published( $item['url_hash'], $item['id'] ) ) {
			return true;
		}
		foreach ( $this->items->find_new_headlines( $item['article_id'] ) as $headline ) {
			if ( TextOverlap::compare_headlines( $item['title'], $headline ) >= self::SAME_HEADLINE ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * What AI says about the subject of a text that AI has written.
	 *
	 * @param string $text Plain text.
	 */
	private static function ask_ai( string $text ): string {
		/**
		 * Checks a text of AI for subjects that need a person.
		 *
		 * @since 1.0.0
		 *
		 * @param string|null $problem Null when nobody has checked it, empty when it is fine, else a sentence.
		 * @param string      $text    Plain text.
		 */
		$problem = apply_filters( 'pressylo_ai_text_problem', null, $text );
		return is_string( $problem ) ? $problem : __( 'AI has written this, and the check by AI is off. A person must read it.', 'pressylo' );
	}

	/**
	 * Whether too much is the same as in the sources.
	 *
	 * @param string       $content Text of the article.
	 * @param list<string> $sources Addresses.
	 */
	private function check_copies( string $content, array $sources ): string {
		foreach ( array_slice( $sources, 0, self::MOST_SOURCES ) as $url ) {
			try {
				$answer = $this->http->request( 'source_' . md5( (string) wp_parse_url( $url, PHP_URL_HOST ) ), 'GET', $url, array( 'Accept' => 'text/html' ), most_bytes: self::MOST_BYTES );
			} catch ( OutsideRequestException ) {
				$answer = array(
					'status' => 0,
					'body'   => '',
				);
			}
			if ( 200 !== $answer['status'] ) {
				return __( 'A source could not be read, so nobody knows whether text was copied.', 'pressylo' );
			}
			if ( TextOverlap::measure( $content, ArticleText::strip( wp_check_invalid_utf8( $answer['body'], true ) ) ) > self::MOST_COPIED ) {
				return __( 'Too many sentences are the same as in the source.', 'pressylo' );
			}
		}
		return '';
	}
}
