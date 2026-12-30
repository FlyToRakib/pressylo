<?php
/**
 * Tells the writer: your article was planned.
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
final class ArticleWasPlanned extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.article_scheduled';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your article was planned', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'article_scheduled';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], 'article_scheduled:' . $payload['article_id'] . ':' . gmdate( 'YmdHi' ) );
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
			'title' => __( 'Your article has a time', 'pressylo' ),
			'text'  => __( 'Somebody has planned when "{headline}" is published.', 'pressylo' ),
		);
	}
}
