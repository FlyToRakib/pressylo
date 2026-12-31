<?php
/**
 * AI has written an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Or it had to stop. The person can go on then.
 */
final class AiDraftFinished extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param AiDraftRepository $drafts What was written.
	 */
	public function __construct( private readonly AiDraftRepository $drafts ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'ai.draft_finished';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'AI has finished a draft', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'ai_draft_finished';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id" and "user_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		// Imported articles tell of themselves when somebody must look.
		$draft = empty( $payload['is_quiet'] ) ? $this->drafts->find_for( $payload['article_id'] ) : null;
		return $draft ? new NewNotification(
			"ai.draft:{$draft['id']}:{$draft['lock_version']}",
			"/articles/{$payload['article_id']}",
			array(
				'headline'    => get_post( $payload['article_id'] )->post_title ?? '',
				'is_finished' => 'finished' === $draft['status'],
				'problem'     => $draft['problem'],
			),
			'post',
			$payload['article_id']
		) : null;
	}

	/**
	 * Who has asked for it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( (int) $payload['user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return empty( $content['is_finished'] ) ? array(
			'title' => __( 'AI had to stop: {headline}', 'pressylo' ),
			'text'  => (string) ( $content['problem'] ?? '' ),
		) : array(
			'title' => __( 'The draft is ready: {headline}', 'pressylo' ),
			'text'  => __( 'Please read it before it is published.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'headline' => __( 'Headline of the article', 'pressylo' ),
		);
	}
}
