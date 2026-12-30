<?php
/**
 * Message: password or second step changed.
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
 * So the person hears at once when somebody else has changed it.
 */
final class SecurityChanged extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'accounts.security_changed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Password or second step changed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'account_security_changed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id" and "change".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'security:' . wp_generate_uuid4(), 'my-account/security', array( 'change' => $payload['change'] ), 'user', $payload['user_id'] );
	}

	/**
	 * The owner of the account.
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
	 * @param array<string, mixed> $content "change".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => match ( $content['change'] ?? '' ) {
				'password_changed'    => __( 'Your password was changed', 'pressylo' ),
				'passkey_added'       => __( 'A passkey was added to your account', 'pressylo' ),
				'passkey_removed'     => __( 'A passkey was removed from your account', 'pressylo' ),
				'second_step_added'   => __( 'A second step was added to your account', 'pressylo' ),
				'second_step_removed' => __( 'A second step was removed from your account', 'pressylo' ),
				'second_step_reset'   => __( 'An administrator has reset your second step', 'pressylo' ),
				default               => __( 'The security of your account was changed', 'pressylo' ),
			},
			'text'  => __( 'If this was not you, choose a new password at once and tell an administrator.', 'pressylo' ),
		);
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_required(): bool {
		return true;
	}
}
