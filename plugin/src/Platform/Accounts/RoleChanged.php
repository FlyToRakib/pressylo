<?php
/**
 * Message: my role was changed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Somebody may do more or less than before.
 */
final class RoleChanged extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'accounts.role_changed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'My role was changed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'role_changed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'role:' . wp_generate_uuid4(), 'my-account', array(), 'user', $payload['user_id'] );
	}

	/**
	 * The person.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( $payload['user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content Nothing.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'Your role was changed', 'pressylo' ),
			'text'  => __( 'You can do other things in the Newsroom now. Open your account to see your role.', 'pressylo' ),
		);
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_required(): bool {
		return true;
	}
}
