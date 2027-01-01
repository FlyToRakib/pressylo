<?php
/**
 * Message: an imported article waits for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the editors of its section. Items without an article wait on the list.
 */
final class ItemWaits extends ArticleNotification {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords         $records    Rows of articles.
	 * @param ArticleAccess          $access     Who may do what.
	 * @param Recipients             $recipients Finds people by their rights.
	 * @param ImportedItemRepository $items      What came from outside.
	 */
	public function __construct( ArticleRecords $records, ArticleAccess $access, Recipients $recipients, private readonly ImportedItemRepository $items ) {
		parent::__construct( $records, $access, $recipients );
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'content_import.item_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An imported article waits', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'import_item_waiting';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "item_id", "source_id" and "article_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $payload['article_id'] ? $this->create( $payload['article_id'], "import_item_waiting:{$payload['item_id']}" ) : null;
	}

	/**
	 * Those who may publish it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->find_people( $payload['article_id'], 'publish_articles' );
	}

	/**
	 * Somebody else may have looked at it.
	 */
	public function get_watched_record(): string {
		return 'post';
	}

	/**
	 * Whether it does not wait any more.
	 *
	 * @param int $record_id The article.
	 */
	public function is_done( int $record_id ): bool {
		return 'waiting' !== ( $this->items->find_by_article( $record_id )['status'] ?? '' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'An imported article waits', 'pressylo' ),
			'text'  => __( '"{headline}" came from outside. Please look at it before it goes online.', 'pressylo' ),
		);
	}
}
