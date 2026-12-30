<?php
/**
 * Tells who can approve an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody with the right in this section. When one of them has done it, the message is gone for all.
 */
final class ApprovalNeeded extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.approval_needed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An article waits for approval', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'article_stage_changed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id", "to_stage" and "change_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$permission = WorkflowStage::get_permission_for( ArticleStage::from( $payload['to_stage'] ) );
		return '' === $permission ? null : $this->create( $payload['article_id'], "stage:{$payload['change_id']}", array( 'stage' => $payload['to_stage'] ) );
	}

	/**
	 * Everybody who may send it on from there.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->find_people( $payload['article_id'], WorkflowStage::get_permission_for( ArticleStage::from( $payload['to_stage'] ) ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'An article waits for you', 'pressylo' ),
			'text'  => __( '"{headline}" waits at: {stage}.', 'pressylo' ),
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

	/**
	 * The name of the stage instead of its key.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array<string, mixed>
	 */
	public function get_values( array $content ): array {
		return array( 'stage' => ArticleStage::tryFrom( $content['stage'] ?? '' )?->get_label() ?? '' ) + $content;
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return parent::get_placeholders() + array( 'stage' => __( 'Stage of the article', 'pressylo' ) );
	}
}
