<?php
/**
 * Job: send newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes on until all is sent or the minute is full.
 */
final class SendNewslettersJob extends BackgroundJob {

	public const KEY = 'newsletters.send_newsletters';

	/**
	 * What is needed.
	 *
	 * @param NewsletterSender $sender Sends.
	 */
	public function __construct( private readonly NewsletterSender $sender ) {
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
		return __( 'Send newsletters', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->sender->send_due( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
