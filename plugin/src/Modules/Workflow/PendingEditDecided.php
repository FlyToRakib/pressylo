<?php
/**
 * Tells what became of a suggested change.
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
 * For whoever suggested it.
 */
final class PendingEditDecided extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.pending_edit_decided';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your change was accepted or refused', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'pending_edit_decided';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id", "pending_edit_id", "user_id" and "is_accepted".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], "pending_edit_decided:{$payload['pending_edit_id']}", array( 'is_accepted' => $payload['is_accepted'] ), "articles/{$payload['article_id']}/changes/{$payload['pending_edit_id']}" );
	}

	/**
	 * Whoever suggested it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( $payload['user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return $content['is_accepted'] ?? true ? array(
			'title' => __( 'Your change was accepted', 'pressylo' ),
			'text'  => __( 'Readers now see your change of "{headline}".', 'pressylo' ),
		) : array(
			'title' => __( 'Your change was refused', 'pressylo' ),
			'text'  => __( 'Your change of "{headline}" was not used.', 'pressylo' ),
		);
	}
}
