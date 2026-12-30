<?php
/**
 * Sends what waits.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs in the background, so a slow receiver slows nobody down.
 */
final class SendWebhooksJob extends BackgroundJob {

	public const KEY = 'api.send_webhooks';

	/**
	 * What is needed.
	 *
	 * @param WebhookSender $sender Sends.
	 */
	public function __construct( private readonly WebhookSender $sender ) {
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
		return __( 'Send webhooks', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->sender->send_waiting( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
