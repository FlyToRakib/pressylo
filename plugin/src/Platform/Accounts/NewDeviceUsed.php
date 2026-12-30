<?php
/**
 * Message: somebody signed in with a new device.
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
 * Sent when the browser was never used for this account before.
 */
final class NewDeviceUsed extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'accounts.new_device_used';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Sign-in with a new device', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'account_device_added';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id" and "device".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'device:' . wp_generate_uuid4(), 'my-account/security', array( 'device' => $payload['device'] ), 'user', $payload['user_id'] );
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
	 * @param array<string, mixed> $content "device".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( 'New sign-in to your account', 'pressylo' ),
			'text'  => __( "Somebody signed in to your account with a device that was not used before: {device}.\n\nIf this was you, you have nothing to do. If not, choose a new password at once and end all other sessions.", 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array( 'device' => __( 'Browser and system', 'pressylo' ) );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_required(): bool {
		return true;
	}
}
