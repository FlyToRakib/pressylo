<?php
/**
 * A webhook does not arrive.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At most once a day for each webhook, and once more when it stops.
 */
final class WebhookFailed extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds people.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'api.webhook_failed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A webhook does not arrive', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'webhook_failed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "webhook_id", "name", "reason" and "is_paused".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"webhook_failed:{$payload['webhook_id']}:" . ( $payload['is_paused'] ? 'paused:' : '' ) . gmdate( 'Ymd' ),
			"api/webhooks/{$payload['webhook_id']}",
			array(
				'name'   => $payload['name'],
				'reason' => $payload['reason'],
				'state'  => $payload['is_paused'] ? __( 'It is switched off now.', 'pressylo' ) : __( 'We tried it for a day.', 'pressylo' ),
			)
		);
	}

	/**
	 * Those who look after the API.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'manage_api' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Webhook does not arrive: {name}', 'pressylo' ),
			'text'  => __( '{reason} {state}', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'   => __( 'Name of the webhook', 'pressylo' ),
			'reason' => __( 'What went wrong', 'pressylo' ),
			'state'  => __( 'What happens now', 'pressylo' ),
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
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'manage_api';
	}
}
