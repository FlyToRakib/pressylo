<?php
/**
 * Message: an account was locked after wrong sign-ins.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For those who manage people.
 */
final class AccountLocked extends NotificationType {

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
		return 'accounts.account_locked';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Account locked after wrong sign-ins', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'account_locked';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id".
	 */
	public function describe( array $payload ): NewNotification {
		$user = get_userdata( $payload['user_id'] );
		// The lock is told once an hour. The hour in the name keeps it at that.
		return new NewNotification( "lock:{$payload['user_id']}:" . gmdate( 'YmdH' ), "people/{$payload['user_id']}", array( 'name' => $user ? $user->display_name : '' ), 'user', $payload['user_id'], 'account_locked' );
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
	 * @param array<string, mixed> $content "name".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'The account of {name} is locked for a while', 'pressylo' ),
			'text'  => __( 'Somebody typed a wrong password too often. It opens again by itself. Ask the person whether it was them.', 'pressylo' ),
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
