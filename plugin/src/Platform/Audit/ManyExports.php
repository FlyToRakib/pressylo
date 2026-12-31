<?php
/**
 * Message: somebody saves many files.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data can leave this way, so administrators look at it.
 */
final class ManyExports extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds them.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'platform.many_exports';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Somebody saves many files', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'many_exports';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id".
	 */
	public function describe( array $payload ): NewNotification {
		$user = get_userdata( $payload['user_id'] );
		// Once an hour is enough.
		return new NewNotification( "exports:{$payload['user_id']}:" . gmdate( 'YmdH' ), "audit-log?actor_id={$payload['user_id']}&entry_group=security", array( 'name' => $user ? $user->display_name : '' ), 'user', $payload['user_id'], 'many_exports' );
	}

	/**
	 * Those who manage people.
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
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( '{name} saves many files', 'pressylo' ),
			'text'  => __( 'More than five files with data in one hour. Ask whether this is right. The audit log shows each one.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array( 'name' => __( 'Name of the person', 'pressylo' ) );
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
	 * Only for those who manage people.
	 */
	public function get_permission(): string {
		return 'manage_people';
	}
}
