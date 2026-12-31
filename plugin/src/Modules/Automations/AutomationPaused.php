<?php
/**
 * An automation was paused.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It waits until somebody looks at it.
 */
final class AutomationPaused extends NotificationType {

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
		return 'automations.automation_paused';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An automation was paused', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'automation_paused';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "automation_id", "name" and "reason".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"automation_paused:{$payload['automation_id']}:" . gmdate( 'YmdHi' ),
			'automations',
			array(
				'name'   => $payload['name'],
				'reason' => $payload['reason'],
			)
		);
	}

	/**
	 * Those who look after automations.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'manage_automations' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Paused: {name}', 'pressylo' ),
			'text'  => __( '{reason}', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'   => __( 'Name of the automation', 'pressylo' ),
			'reason' => __( 'Why it was paused', 'pressylo' ),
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
		return 'manage_automations';
	}
}
