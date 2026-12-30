<?php
/**
 * Tells the newsroom about breaking news.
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
 * So front page and social media can follow at once.
 */
final class BreakingNewsPublished extends ArticleNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.breaking_news_published';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Breaking news was published', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'breaking_news_published';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], 'breaking:' . $payload['article_id'] . ':' . gmdate( 'YmdH' ) );
	}

	/**
	 * Editors and the audience team.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( ...$this->find_people( $payload['article_id'], 'publish_breaking_news' ), ...$this->find_people( $payload['article_id'], 'manage_push' ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Breaking news', 'pressylo' ),
			'text'  => __( '"{headline}" is on the website.', 'pressylo' ),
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
	 * It cannot wait until the morning.
	 */
	public function is_urgent(): bool {
		return true;
	}
}
