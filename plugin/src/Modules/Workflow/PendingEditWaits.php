<?php
/**
 * Tells who can decide about a suggested change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the editors of the section.
 */
final class PendingEditWaits extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.pending_edit_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Somebody suggests a change', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'pending_edit_submitted';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id" and "pending_edit_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], "pending_edit:{$payload['pending_edit_id']}", path: "articles/{$payload['article_id']}/changes/{$payload['pending_edit_id']}" );
	}

	/**
	 * Everybody who may change the published article.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->find_people( $payload['article_id'], 'edit_published_articles' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A change waits for you', 'pressylo' ),
			'text'  => __( 'Somebody suggests a change of "{headline}".', 'pressylo' ),
		);
	}
}
