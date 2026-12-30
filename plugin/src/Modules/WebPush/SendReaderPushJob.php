<?php
/**
 * Job: send push messages to readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In groups, so that a large audience never stops the website.
 */
final class SendReaderPushJob extends BackgroundJob {

	public const KEY = 'web_push.send_push_messages';

	/**
	 * What is needed.
	 *
	 * @param ReaderPush $push Sends.
	 */
	public function __construct( private readonly ReaderPush $push ) {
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
		return __( 'Send push messages to readers', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->push->send_open( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
