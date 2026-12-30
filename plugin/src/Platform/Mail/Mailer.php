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
	 * What is needed.
	 *
	 * @param EmailLogEntryRepository    $log          The log.
	 * @param EmailSuppressionRepository $suppressions Addresses that get nothing.
	 * @param EmailSettings              $settings     Sender and speed.
	 * @param EmailLayout                $layout       The design.
	 * @param EmailSender                $sender       Chooses the way.
	 * @param EmailAccounts              $accounts     Knows which services were tested.
	 * @param Installation               $installation Knows whether this is a copy.
	 * @param JobRunner                  $jobs         The background.
	 */
	public function __construct(
		private readonly EmailLogEntryRepository $log,
		private readonly EmailSuppressionRepository $suppressions,
		private readonly EmailSettings $settings,
		private readonly EmailLayout $layout,
		private readonly EmailSender $sender,
		private readonly EmailAccounts $accounts,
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
	 * @param string       $way     Only for a test: the service that sends it.
	 * @throws ActionException When the server does not take it.
	 */
	public function send_now( EmailMessage $message, string $way = '' ): void {
		$id = $this->log->add( $message, EmailStatus::Sending, time(), false );
		try {
			$this->log->finish( $id, $this->deliver( $message, $way ) );
			$this->accounts->mark_as_tested( $way );
		} catch ( Throwable $failure ) {
			$this->log->finish( $id, EmailStatus::Failed, $failure->getMessage() );
			if ( '' !== $way ) {
				// Whoever tests a service must know what it says.
				throw new ActionException( 'email_not_sent', esc_html( $failure->getMessage() ), 503 );
			}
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
	 * Tells the background that something waits.
	 */
	private function wake(): void {
		$this->jobs->add_once( SendEmailsJob::KEY, JobRunner::PRIORITY_URGENT );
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
			$is_final = 0 === $wait || ( $failure instanceof MailFailure && ( $failure->is_address_wrong || $failure->is_unclear ) );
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
	 * @param string       $way     Only for a test: the service that sends it.
	 * @return EmailStatus What happened.
	 * @throws MailFailure When it was not taken.
	 */
	private function deliver( EmailMessage $message, string $way = '' ): EmailStatus {
		$obstacle = $this->find_obstacle( $message->recipient, $message->is_requested );
		if ( $obstacle ) {
			return $obstacle;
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
			$this->sender->send( $this->create_email( $message->recipient, $message->subject, $html, $text, reply_address: $message->reply_address ), $way );
		} catch ( MailFailure $failure ) {
			if ( $failure->is_address_wrong ) {
				$this->suppressions->add( $message->recipient, EmailSuppressionRepository::BOUNCE );
			}
			throw $failure;
		}
		return EmailStatus::Sent;
	}

	/**
	 * Sends a newsletter to several people at the same time. It is not in the
	 * log, because the issue itself counts.
	 *
	 * @param list<array{address: string, html: string, text: string, headers: array<string, string>}> $people  At most 20.
	 * @param string                                                                                   $subject One line.
	 * @return list<EmailStatus> In the same order. "queued": it was surely not sent and can be tried again.
	 */
	public function send_newsletter( array $people, string $subject ): array {
		$results = array();
		$emails  = array();
		foreach ( $people as $place => $person ) {
			try {
				$results[ $place ] = $this->find_obstacle( $person['address'], false );
			} catch ( MailFailure ) {
				$results[ $place ] = EmailStatus::Failed;
			}
			if ( ! $results[ $place ] ) {
				$emails[ $place ] = $this->create_email( $person['address'], $subject, $person['html'], $person['text'], $person['headers'], true );
			}
		}
		$places = array_keys( $emails );
		foreach ( $emails ? $this->sender->send_newsletter( array_values( $emails ) ) : array() as $index => $failure ) {
			$place             = $places[ $index ];
			$results[ $place ] = EmailStatus::Sent;
			if ( $failure ) {
				$results[ $place ] = $failure->wants_reserve ? EmailStatus::Queued : EmailStatus::Failed;
				if ( $failure->is_address_wrong ) {
					$this->suppressions->add( $people[ $place ]['address'], EmailSuppressionRepository::BOUNCE );
					$results[ $place ] = EmailStatus::Bounced;
				}
			}
		}
		return array_values( array_filter( $results ) );
	}

	/**
	 * Why an email may not be sent.
	 *
	 * @param string $recipient    Email address.
	 * @param bool   $is_requested Whether the person waits for it now.
	 * @throws MailFailure When it is no address.
	 */
	private function find_obstacle( string $recipient, bool $is_requested ): ?EmailStatus {
		if ( ! is_email( $recipient ) ) {
			throw new MailFailure( esc_html__( 'This is not an email address.', 'pressylo' ), true );
		}
		if ( $is_requested ) {
			return null;
		}
		if ( ! $this->installation->is_original_site() ) {
			return EmailStatus::Held;
		}
		return $this->suppressions->is_blocked( $recipient ) ? EmailStatus::Suppressed : null;
	}

	/**
	 * Adds the sender.
	 *
	 * @param string                $recipient Email address.
	 * @param string                $subject   One line.
	 * @param string                $html      The email as a page.
	 * @param string                $text      The same as plain text.
	 * @param array<string, string> $headers   More headers.
	 * @param bool                  $is_bulk   Whether it is a newsletter.
	 * @param string                $reply_address Who gets the answer. Empty for the usual one.
	 */
	private function create_email( string $recipient, string $subject, string $html, string $text, array $headers = array(), bool $is_bulk = false, string $reply_address = '' ): OutgoingEmail {
		$from = $this->settings->get_from_address();
		return new OutgoingEmail(
			array( $recipient ),
			trim( (string) preg_replace( '/\s+/', ' ', $subject ) ),
			$html,
			$text,
			$this->settings->get_sender_name(),
			'' === $from ? self::get_standard_address() : $from,
			'' === $reply_address ? $this->settings->get_reply_address() : $reply_address,
			$headers,
			$is_bulk
		);
	}

	/**
	 * The address that WordPress uses.
	 */
	public static function get_standard_address(): string {
		$host = (string) preg_replace( '/^www\./', '', (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filter of WordPress, so plugins for email keep working.
		return (string) apply_filters( 'wp_mail_from', "wordpress@{$host}" );
	}
}
