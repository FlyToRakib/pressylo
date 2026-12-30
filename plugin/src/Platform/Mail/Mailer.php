<?php
/**
 * Sends all emails of Pressylo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Core\Installation;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Jobs\JobRunner;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every email is in the log. Most wait for the background, so nobody waits
 * for a mail server.
 */
final class Mailer {

	/**
	 * Seconds until the next try.
	 */
	private const WAIT_SECONDS = array( 60, 300, 1800, 7200 );

	/**
	 * Whether the background was already told to begin.
	 *
	 * @var bool
	 */
	private bool $is_woken = false;

	/**
	 * What is needed.
	 *
	 * @param EmailLogEntryRepository    $log          The log.
	 * @param EmailSuppressionRepository $suppressions Addresses that get nothing.
	 * @param EmailSettings              $settings     Sender and speed.
	 * @param EmailLayout                $layout       The design.
	 * @param WordPressTransport         $transport    Hands emails over.
	 * @param Installation               $installation Knows whether this is a copy.
	 * @param JobRunner                  $jobs         The background.
	 */
	public function __construct(
		private readonly EmailLogEntryRepository $log,
		private readonly EmailSuppressionRepository $suppressions,
		private readonly EmailSettings $settings,
		private readonly EmailLayout $layout,
		private readonly WordPressTransport $transport,
		private readonly Installation $installation,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Lets an email wait for the background.
	 *
	 * @param EmailMessage $message The email. Its text is kept, so it must not hold a secret link.
	 * @return int Id in the log.
	 */
	public function queue( EmailMessage $message ): int {
		$id = $this->log->add( $message, EmailStatus::Queued, time(), true );
		$this->wake();
		return $id;
	}

	/**
	 * Sends an email that somebody waits for, or one with a secret link. Its
	 * text is not kept.
	 *
	 * @param EmailMessage $message The email.
	 * @throws ActionException When the server does not take it.
	 */
	public function send_now( EmailMessage $message ): void {
		$id = $this->log->add( $message, EmailStatus::Sending, time(), false );
		try {
			$this->log->finish( $id, $this->deliver( $message ) );
		} catch ( Throwable $failure ) {
			$this->log->finish( $id, EmailStatus::Failed, $failure->getMessage() );
			throw new ActionException( 'email_not_sent', esc_html__( 'The email could not be sent. Please try again later or ask an administrator.', 'pressylo' ), 503 );
		}
	}

	/**
	 * Sends what is due.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left for now.
	 */
	public function send_due( callable $must_pause ): bool {
		// What is queued from now on needs a new call.
		$this->is_woken = false;

		$limit = $this->settings->get_minute_limit();
		$left  = $limit > 0 ? $limit - $this->log->count_sent_since( time() - MINUTE_IN_SECONDS ) : PHP_INT_MAX;
		while ( $left > 0 ) {
			$entries = $this->log->claim_due( min( 10, $left ) );
			if ( ! $entries ) {
				return true;
			}
			foreach ( $entries as $entry ) {
				$this->send_entry( $entry );
				--$left;
			}
			if ( $must_pause() ) {
				return false;
			}
		}
		// The task of the next minute goes on.
		return true;
	}

	/**
	 * Sends an email of the log once more.
	 *
	 * @param array<string, mixed> $entry Entry.
	 */
	public function queue_again( array $entry ): void {
		$this->suppressions->remove( $this->log->read_recipient( $entry ), EmailSuppressionRepository::BOUNCE );
		$this->log->queue_again( $entry['id'], time(), '', true );
		$this->wake();
	}

	/**
	 * Tells the background once in each request.
	 */
	private function wake(): void {
		if ( ! $this->is_woken ) {
			$this->is_woken = true;
			$this->jobs->add( SendEmailsJob::KEY, array(), 0, JobRunner::PRIORITY_URGENT );
		}
	}

	/**
	 * Sends one entry of the log.
	 *
	 * @param array<string, mixed> $entry Entry.
	 */
	private function send_entry( array $entry ): void {
		try {
			$message = $this->log->read_message( $entry );
			$status  = $message ? $this->deliver( $message ) : EmailStatus::Failed;
			$this->log->finish( $entry['id'], $status );
		} catch ( Throwable $failure ) {
			$wait     = self::WAIT_SECONDS[ $entry['attempts'] - 1 ] ?? 0;
			$is_final = 0 === $wait || ( $failure instanceof MailFailure && $failure->is_address_wrong );
			if ( $is_final ) {
				$this->log->finish( $entry['id'], EmailStatus::Failed, $failure->getMessage() );
			} else {
				$this->log->queue_again( $entry['id'], time() + $wait, $failure->getMessage() );
			}
		}
	}

	/**
	 * Checks an email and hands it over.
	 *
	 * @param EmailMessage $message The email.
	 * @return EmailStatus What happened.
	 * @throws MailFailure When it was not taken.
	 */
	private function deliver( EmailMessage $message ): EmailStatus {
		if ( ! is_email( $message->recipient ) ) {
			throw new MailFailure( esc_html__( 'This is not an email address.', 'pressylo' ), true );
		}
		if ( ! $message->is_requested ) {
			if ( ! $this->installation->is_original_site() ) {
				return EmailStatus::Held;
			}
			if ( $this->suppressions->is_blocked( $message->recipient ) ) {
				return EmailStatus::Suppressed;
			}
		}
		$is_switched = switch_to_locale( $message->locale );
		try {
			$html = $this->layout->create_page( $message );
			$text = $this->layout->create_text( $message );
		} finally {
			if ( $is_switched ) {
				restore_previous_locale();
			}
		}
		try {
			$this->transport->send( $message->recipient, trim( (string) preg_replace( '/\s+/', ' ', $message->subject ) ), $html, $text, $this->create_headers() );
		} catch ( MailFailure $failure ) {
			if ( $failure->is_address_wrong ) {
				$this->suppressions->add( $message->recipient, EmailSuppressionRepository::BOUNCE );
			}
			throw $failure;
		}
		return EmailStatus::Sent;
	}

	/**
	 * Sender and address for answers.
	 *
	 * @return array<string, string>
	 */
	private function create_headers(): array {
		// No line breaks and signs with a meaning in a header.
		$name    = trim( (string) preg_replace( '/[\r\n"<>,;:]+/', ' ', $this->settings->get_sender_name() ) );
		$from    = $this->settings->get_from_address();
		$headers = array( 'From' => $name . ' <' . ( '' === $from ? self::get_standard_address() : $from ) . '>' );
		$reply   = $this->settings->get_reply_address();
		if ( '' !== $reply ) {
			$headers['Reply-To'] = $reply;
		}
		return $headers;
	}

	/**
	 * The address that WordPress uses.
	 */
	private static function get_standard_address(): string {
		$host = (string) preg_replace( '/^www\./', '', (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filter of WordPress, so plugins for email keep working.
		return (string) apply_filters( 'wp_mail_from', "wordpress@{$host}" );
	}
}
