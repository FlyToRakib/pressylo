<?php
/**
 * Receives what other places send.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything goes through here, so the same rules count for all.
 */
final class ImportedItems {

	public const STATES = array( 'received', 'working', 'writing', 'draft', 'idea', 'waiting', 'published', 'skipped' );

	/**
	 * So many times more than usual within an hour looks like a mistake.
	 */
	private const FLOOD = 10;

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $items   All items.
	 * @param ImportSourceRepository $sources All sources.
	 * @param ArticleRecords         $records Version of an article.
	 * @param JobRunner              $jobs    The background.
	 */
	public function __construct(
		private readonly ImportedItemRepository $items,
		private readonly ImportSourceRepository $sources,
		private readonly ArticleRecords $records,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		$text   = array( 'type' => 'string' );
		return array(
			'id'           => $number,
			'version'      => $number,
			'source_id'    => $number,
			'title'        => $text,
			'original_url' => $text,
			'article_id'   => $number,
			'article_url'  => $text,
			'status'       => InputFields::choice( self::STATES ),
			'wait_reason'  => $text,
			'created_at'   => $text,
		);
	}

	/**
	 * An item.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope Articles that the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->items->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Takes an item. The work follows in the background.
	 *
	 * @param array<string, mixed> $source  The source.
	 * @param array<string, mixed> $data    Fields of ImportFields.
	 * @param int                  $user_id Who sends it.
	 * @return array{0: array<string, mixed>, 1: bool} The item, and whether it is new or changed.
	 * @throws ActionException When somebody else has deleted it.
	 */
	public function receive( array $source, array $data, int $user_id ): array {
		$hash = self::hash( (string) $data['external_id'] );
		$url  = sanitize_url( (string) ( $data['original_url'] ?? '' ), array( 'http', 'https' ) );
		$new  = array(
			'title'        => mb_substr( sanitize_text_field( empty( $data['headline'] ) ? wp_trim_words( $data['material'] ?? '', 12 ) : $data['headline'] ), 0, 300 ),
			'original_url' => $url,
			'url_hash'     => '' === $url ? '' : self::hash( self::shorten_url( $url ) ),
			'payload'      => array( 'original_url' => $url ) + $data,
			'status'       => 'received',
			'wait_reason'  => '',
		);
		$old  = $this->items->find_by_hash( $source['id'], $hash );
		if ( $old && ! $this->can_replace( $source, $old, $new['payload'] ) ) {
			return array( $old, false );
		}
		if ( $old ) {
			$this->items->update( $old['id'], $new, $old['lock_version'] );
		} else {
			$this->items->add(
				$new + array(
					'source_id'       => $source['id'],
					'item_hash'       => $hash,
					'article_id'      => 0,
					'article_version' => 0,
				),
				$user_id
			);
		}
		$this->jobs->add_once( ProcessItemsJob::KEY );
		return array( $this->items->find_by_hash( $source['id'], $hash ) ?? throw ActionException::not_found(), true );
	}

	/**
	 * Stops a source that suddenly sends far too much.
	 *
	 * @param array<string, mixed> $source The source.
	 * @return bool Whether it was stopped now.
	 */
	public function stop_flood( array $source ): bool {
		return $source['is_trusted']
			&& $this->items->count_since( $source['id'], 'created_at', HOUR_IN_SECONDS ) > self::FLOOD * $source['hourly_limit']
			&& $this->sources->stop( $source['id'] ) > 0;
	}

	/**
	 * Whether a second message changes the first one. Never after a person has
	 * worked on the article.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $old    The item.
	 * @param array<string, mixed> $data   What was sent now.
	 */
	private function can_replace( array $source, array $old, array $data ): bool {
		if ( empty( $source['rules']['accepts_updates'] ) || ! in_array( $old['status'], array( 'received', 'draft', 'waiting' ), true ) || $old['payload'] == $data ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- The order of fields does not matter.
			return false;
		}
		$post = $old['article_id'] ? get_post( $old['article_id'] ) : null;
		return 0 === $old['article_id'] || ( $post && 'draft' === $post->post_status && $old['article_version'] === (int) $this->records->get( $post )['lock_version'] );
	}

	/**
	 * Numbers of other programs can be long and secret.
	 *
	 * @param string $text Any text.
	 */
	public static function hash( string $text ): string {
		return hash( 'sha256', $text );
	}

	/**
	 * An address without the parts that only count visits.
	 *
	 * @param string $url An address.
	 */
	private static function shorten_url( string $url ): string {
		$url = (string) preg_replace( '/#.*$/', '', $url );
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $values );
		$counted = array_filter( array_keys( $values ), static fn( int|string $name ): bool => 1 === preg_match( '/^(utm_|fbclid$|gclid$)/', (string) $name ) );
		return untrailingslashit( strtolower( (string) preg_replace( '/^https?:\/\/(www\.)?/i', '', remove_query_arg( array_map( strval( ... ), $counted ), $url ) ) ) );
	}

	/**
	 * What programs hear about an item.
	 *
	 * @param array<string, mixed> $row The item.
	 * @return array<string, int|string>
	 */
	public static function describe_event( array $row ): array {
		return array(
			'item_id'     => $row['id'],
			'source_id'   => $row['source_id'],
			'article_id'  => $row['article_id'],
			'external_id' => (string) ( $row['payload']['external_id'] ?? '' ),
		);
	}

	/**
	 * An item for people and programs.
	 *
	 * @param array<string, mixed> $row The item.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'id'           => $row['id'],
			'version'      => $row['lock_version'],
			'source_id'    => $row['source_id'],
			'title'        => $row['title'],
			'original_url' => $row['original_url'],
			'article_id'   => $row['article_id'],
			'article_url'  => 'published' === $row['status'] && 'publish' === get_post_status( $row['article_id'] ) ? (string) get_permalink( $row['article_id'] ) : '',
			'status'       => $row['status'],
			'wait_reason'  => $row['wait_reason'],
			'created_at'   => Moment::format( $row['created_at'] ),
		);
	}
}
