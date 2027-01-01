<?php
/**
 * Fetches from feeds and outside APIs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleText;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the one safe client is used. Nothing older than two days is taken, so a
 * new source does not fill the newsroom.
 */
final class SourceVisitor {

	private const OLDEST        = 2 * DAY_IN_SECONDS;
	private const MOST_FAILURES = 5;
	private const MOST_BYTES    = 3 * MB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $sources All sources.
	 * @param ImportedItemRepository $table   What is known.
	 * @param ImportSources          $rules   Passwords.
	 * @param ImportedItems          $items   Takes them.
	 * @param HttpClient             $http    Asks the server.
	 */
	public function __construct(
		private readonly ImportSourceRepository $sources,
		private readonly ImportedItemRepository $table,
		private readonly ImportSources $rules,
		private readonly ImportedItems $items,
		private readonly HttpClient $http,
	) {
	}

	/**
	 * Visits a source.
	 *
	 * @param array<string, mixed> $source The source.
	 * @return int How many new items it had.
	 * @throws OutsideRequestException When there was no useful answer.
	 */
	public function visit( array $source ): int {
		$next = time() + MINUTE_IN_SECONDS * $source['minutes_between'];
		try {
			$entries = $this->read( $source );
		} catch ( OutsideRequestException $error ) {
			$problem = wp_specialchars_decode( $error->getMessage(), ENT_QUOTES );
			$this->sources->save_visit( $source['id'], gmdate( 'Y-m-d H:i:s', $next ), $problem );
			if ( self::MOST_FAILURES === $source['failure_count'] + 1 ) {
				Events::send(
					'import_source_failed',
					array(
						'source_id' => $source['id'],
						'name'      => $source['name'],
						'reason'    => $problem,
					),
					Actor::for_system()
				);
			}
			throw $error;
		}
		$this->sources->save_visit( $source['id'], gmdate( 'Y-m-d H:i:s', $next ), '' );
		$hashes = array_map( static fn( array $entry ): string => ImportedItems::hash( (string) $entry['external_id'] ), $entries );
		$known  = empty( $source['rules']['accepts_updates'] ) ? $this->table->find_known( $source['id'], $hashes ) : array();
		$count  = 0;
		$this->table->mark_seen( $source['id'], $hashes );
		// The oldest first, so the newest article stands on top.
		foreach ( array_reverse( $entries, true ) as $key => $entry ) {
			if ( ! isset( $known[ $hashes[ $key ] ] ) && self::is_wanted( $entry, $source['rules'] ) ) {
				$count += $this->items->receive( $source, $entry, $source['created_by'] )[1] ? 1 : 0;
			}
		}
		return $count;
	}

	/**
	 * Asks the server.
	 *
	 * @param array<string, mixed> $source The source.
	 * @return list<array<string, mixed>>
	 * @throws OutsideRequestException When there was no useful answer.
	 */
	public function read( array $source ): array {
		$secret = $this->rules->get_secret( $source );
		$is_api = 'api' === $source['source_type'];
		$answer = $this->http->request(
			"import_{$source['id']}",
			'GET',
			$source['url'],
			array( 'Accept' => $is_api ? 'application/json' : 'application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.8' ) + ( '' === $secret ? array() : array( 'Authorization' => $secret ) ),
			most_bytes: self::MOST_BYTES
		);
		if ( 200 !== $answer['status'] ) {
			/* translators: %d: a code such as 404. */
			throw new OutsideRequestException( esc_html( sprintf( __( 'The other side answered with %d.', 'pressylo' ), $answer['status'] ) ) );
		}
		return $is_api ? JsonReader::read( $answer['body'], $source['rules'] ) : FeedReader::read( $answer['body'] );
	}

	/**
	 * Whether an entry fits to the rules.
	 *
	 * @param array<string, mixed> $entry Fields of ImportFields.
	 * @param array<string, mixed> $rules Rules of the source.
	 */
	private static function is_wanted( array $entry, array $rules ): bool {
		if ( '' === (string) $entry['external_id'] || ( isset( $entry['published_at'] ) && strtotime( $entry['published_at'] ) < time() - self::OLDEST ) ) {
			return false;
		}
		$text = mb_strtolower( implode( ' ', array( $entry['headline'] ?? '', $entry['standfirst'] ?? '', ArticleText::strip( $entry['body'] ?? '' ), implode( ' ', $entry['topics'] ?? array() ) ) ) );
		$has  = static fn( array $words ): bool => array() !== array_filter( $words, static fn( string $word ): bool => str_contains( $text, mb_strtolower( $word ) ) );
		return ( empty( $rules['needed_words'] ) || $has( $rules['needed_words'] ) ) && ! $has( $rules['refused_words'] ?? array() );
	}
}
