<?php
/**
 * Sends the emails that wait.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes on until nothing is due or the time is over.
 */
final class SendEmailsJob extends BackgroundJob {

	public const KEY = 'mail.send_waiting_emails';

	/**
	 * What is needed.
	 *
	 * @param Mailer $mailer Sends.
	 */
	public function __construct( private readonly Mailer $mailer ) {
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
		return __( 'Send waiting emails', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->mailer->send_due( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
