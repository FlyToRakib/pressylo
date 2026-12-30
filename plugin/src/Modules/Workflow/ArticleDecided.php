<?php
/**
 * Tells the writer what became of an article.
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
 * Sent back or approved.
 */
final class ArticleDecided extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.article_decided';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your article was approved or sent back', 'pressylo' );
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
	 * @param array<string, mixed> $payload "article_id", "from_stage", "to_stage" and "change_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$is_from_writer = '' === WorkflowStage::get_permission_for( ArticleStage::from( $payload['from_stage'] ) );
		return $is_from_writer && ArticleStage::Spiked->value !== $payload['to_stage'] ? null : $this->create( $payload['article_id'], "decided:{$payload['change_id']}", array( 'stage' => $payload['to_stage'] ) );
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
	public function write( array $content ): array {
		return match ( ArticleStage::tryFrom( $content['stage'] ?? '' ) ) {
			ArticleStage::Returned => array(
				'title' => __( 'Your article came back', 'pressylo' ),
				'text'  => __( 'Something is missing in "{headline}". Open it to see the reason.', 'pressylo' ),
			),
			ArticleStage::Spiked   => array(
				'title' => __( 'Your article was put aside', 'pressylo' ),
				'text'  => __( '"{headline}" will not be used. Open it to see the reason.', 'pressylo' ),
			),
			default                => array(
				'title' => __( 'Your article goes on', 'pressylo' ),
				'text'  => __( '"{headline}" is now at: {stage}.', 'pressylo' ),
			),
		};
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
