<?php
/**
 * Reminds the writer of the deadline.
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
 * Two hours before.
 */
final class DeadlineNear extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.deadline_near';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A deadline is near', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'deadline_approached';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id" and "due_at".
	 */
	public function describe( array $payload ): ?NewNotification {
		return empty( $payload['article_id'] ) ? null : $this->create( $payload['article_id'], "deadline_near:{$payload['article_id']}:{$payload['due_at']}" );
	}

	/**
	 * The writer.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->find_writer( $payload['article_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'The deadline is near', 'pressylo' ),
			'text'  => __( '"{headline}" must be done within two hours.', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push' );
	}
}
