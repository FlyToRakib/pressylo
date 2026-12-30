<?php
/**
 * Tells that a planned article is not on the website.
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
 * It also comes at night.
 */
final class PublishingFailed extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.publishing_failed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Publishing failed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'publishing_failed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id" and "failed_on".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], "publishing_failed:{$payload['article_id']}:{$payload['failed_on']}" );
	}

	/**
	 * The writer and everybody who may publish it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( ...$this->find_writer( $payload['article_id'] ), ...$this->find_people( $payload['article_id'], 'publish_articles' ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'An article was not published', 'pressylo' ),
			'text'  => __( 'The time of "{headline}" is over, but it is not on the website. Please publish it by hand.', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push', 'email' );
	}

	/**
	 * It cannot wait until the morning.
	 */
	public function is_urgent(): bool {
		return true;
	}
}
