<?php
/**
 * Takes messages back when the work behind them is done.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Done by one is done for all, wherever it was done: here, in wp-admin or by an app.
 */
final class DoneWork {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries    $registries    All types.
	 * @param NotificationRepository $notifications The messages.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationRepository $notifications,
	) {
	}

	/**
	 * Looks at everything that is unread. Runs every minute, before anything is sent.
	 */
	public function close(): void {
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			$record_type = $type->get_watched_record();
			if ( '' === $record_type ) {
				continue;
			}
			foreach ( $this->notifications->find_open_records( $type->get_key(), $record_type ) as $id ) {
				if ( $type->is_done( $id ) ) {
					$this->notifications->close( $record_type, $id, $type->get_key() );
				}
			}
		}
	}
}
