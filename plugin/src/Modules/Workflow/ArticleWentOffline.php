<?php
/**
 * Tells the writer: your article was taken back.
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
 * Only when somebody else did it.
 */
final class ArticleWentOffline extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.article_unpublished';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your article was taken back', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'article_unpublished';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], 'article_unpublished:' . $payload['article_id'] . ':' . gmdate( 'YmdHi' ) );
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
			'title' => __( 'Your article was taken back', 'pressylo' ),
			'text'  => __( '"{headline}" is not on the website any more.', 'pressylo' ),
		);
	}
}
