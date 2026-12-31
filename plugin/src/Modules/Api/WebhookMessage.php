<?php
/**
 * What a webhook says.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Modules\Articles\ArticleRecords;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what the public API shows, too. A draft never sends its text.
 */
final class WebhookMessage {

	public const API_VERSION = 1;

	/**
	 * What is needed.
	 *
	 * @param PublicData     $data    Public articles.
	 * @param ArticleRecords $records Stage of an article.
	 */
	public function __construct(
		private readonly PublicData $data,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * The message.
	 *
	 * @param string               $event   Name of the event.
	 * @param array<string, mixed> $payload What happened.
	 * @return array{delivery_id: string, event: string, occurred_at: string, api_version: int, data: array<string, mixed>}
	 */
	public function create( string $event, array $payload ): array {
		// Numbers and yes or no, never words: a name could be in them.
		$data = array_filter( $payload, static fn( mixed $value ): bool => is_int( $value ) || is_bool( $value ) );
		if ( isset( $payload['external_id'] ) ) {
			// The number that the other program has given itself.
			$data['external_id'] = (string) $payload['external_id'];
		}
		$id   = (int) ( $payload['article_id'] ?? 0 );
		if ( $id > 0 ) {
			$data['article'] = $this->describe_article( $id );
		}
		return array(
			'delivery_id' => wp_generate_uuid4(),
			'event'       => $event,
			'occurred_at' => gmdate( DATE_ATOM ),
			'api_version' => self::API_VERSION,
			'data'        => $data,
		);
	}

	/**
	 * A public article, or only the stage of another one.
	 *
	 * @param int $id The article.
	 * @return array<string, mixed>
	 */
	private function describe_article( int $id ): array {
		$public = $this->data->describe_article( $id );
		$post   = $public ? null : get_post( $id );
		return $public ?? array(
			'id'    => $id,
			'stage' => $post instanceof WP_Post ? (string) $this->records->get( $post )['stage'] : '',
		);
	}
}
