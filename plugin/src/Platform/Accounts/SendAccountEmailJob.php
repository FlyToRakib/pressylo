<?php
/**
 * Sends invitations and links for new passwords.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In a job, so the time of an answer never tells whether an account exists,
 * and a failed email is tried again.
 */
final class SendAccountEmailJob extends BackgroundJob {

	public const KEY = 'accounts.send_account_email';

	public const INVITATION     = 'invitation';
	public const PASSWORD_RESET = 'password_reset';
	public const REGISTRATION   = 'registration';

	/**
	 * What is needed.
	 *
	 * @param AccountMailer $mailer Sends emails.
	 */
	public function __construct( private readonly AccountMailer $mailer ) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Email about an account', 'pressylo' );
	}

	/**
	 * Sends one email.
	 *
	 * @param array<string, mixed> $arguments "kind" and "user_id". 0 when nobody has this name.
	 * @param JobProgress          $progress  Not needed.
	 * @throws RuntimeException When the email could not be sent.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$user = get_userdata( (int) $arguments['user_id'] );
		if ( $user && AccountStatus::Active === AccountStatus::get( $user->ID ) ) {
			$is_sent = match ( $arguments['kind'] ) {
				self::INVITATION   => $this->mailer->send_invitation( $user ),
				self::REGISTRATION => $this->mailer->send_registration( $user ),
				default            => $this->mailer->send_password_reset( $user ),
			};
			if ( ! $is_sent ) {
				throw new RuntimeException( 'The email about an account was not sent.' );
			}
		}
		$progress->finish();
	}
}
