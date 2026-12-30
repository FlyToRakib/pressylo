<?php
/**
 * Message: a part of the system has a problem.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Health;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For administrators, once for each new problem.
 */
final class ServiceNeedsHelp extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds administrators.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'platform.service_needs_help';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Problem of the system', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'service_needs_help';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "check", "label" and "problem".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"health:{$payload['check']}:" . gmdate( 'YmdH' ),
			'health',
			array(
				'label'   => $payload['label'],
				'problem' => $payload['problem'],
			)
		);
	}

	/**
	 * Administrators.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( $this->get_permission() );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content "label" and "problem".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'Problem: {label}', 'pressylo' ),
			'text'  => '{problem}',
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'label'   => __( 'Part of the system', 'pressylo' ),
			'problem' => __( 'What is wrong', 'pressylo' ),
		);
	}

	/**
	 * On at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'email' );
	}

	/**
	 * Only for those who may look at the system.
	 */
	public function get_permission(): string {
		return 'view_health';
	}
}
