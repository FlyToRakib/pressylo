<?php
/**
 * Sends messages that cannot wait.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes on until nothing is due or the time is over.
 */
final class DeliverNotificationsJob extends BackgroundJob {

	public const KEY = 'notifications.deliver_notifications';

	/**
	 * What is needed.
	 *
	 * @param NotificationDeliverer $deliverer Sends.
	 */
	public function __construct( private readonly NotificationDeliverer $deliverer ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Send notifications', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->deliverer->deliver_due( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
