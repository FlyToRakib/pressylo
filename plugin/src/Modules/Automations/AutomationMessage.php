<?php
/**
 * What an automation tells people.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its words come from the automation.
 */
final class AutomationMessage extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'automations.automation_message';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A message of an automation', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'automation_message';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "people", "title", "text", "article_id" and "run_key".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			'automation_message:' . sha1( "{$payload['run_key']}|{$payload['title']}" ),
			$payload['article_id'] ? "articles/{$payload['article_id']}" : 'home',
			array(
				'headline' => $payload['title'],
				'text'     => $payload['text'],
			),
			$payload['article_id'] ? 'post' : '',
			$payload['article_id']
		);
	}

	/**
	 * Those who were chosen.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $payload['people'];
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( '{headline}', 'pressylo' ),
			'text'  => __( '{text}', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'headline' => __( 'Title of the message', 'pressylo' ),
			'text'     => __( 'Text of the message', 'pressylo' ),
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
