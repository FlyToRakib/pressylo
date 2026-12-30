<?php
/**
 * Chooses the way for an email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The reserve is only used when an email was surely not sent, so nobody gets
 * one twice.
 */
final class EmailSender {

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts      $accounts Connected services.
	 * @param WordPressTransport $website  The website itself, or its mail server.
	 */
	public function __construct(
		private readonly EmailAccounts $accounts,
		private readonly WordPressTransport $website,
	) {
	}

	/**
	 * Sends an email.
	 *
	 * @param OutgoingEmail $email The email.
	 * @param string        $way   Only this one, e.g. for a test. Empty chooses.
	 * @throws MailFailure When it was not taken.
	 */
	public function send( OutgoingEmail $email, string $way = '' ): void {
		if ( '' !== $way ) {
			$this->send_through( $way, $email );
			return;
		}
		$main = $this->accounts->get_way( EmailAccounts::MAIN );
		if ( $email->is_bulk ) {
			// A newsletter can wait, so it never uses up the reserve.
			$own = $this->accounts->get_way( EmailAccounts::NEWSLETTER );
			$this->send_through( '' === $own ? $main : $own, $email );
			return;
		}
		try {
			$this->send_through( $main, $email );
		} catch ( MailFailure $failure ) {
			$reserve = $this->accounts->get_way( EmailAccounts::RESERVE );
			if ( ! $failure->wants_reserve || '' === $reserve ) {
				throw $failure;
			}
			$this->send_through( $reserve, $email );
		}
	}

	/**
	 * Sends it one way.
	 *
	 * @param string        $way   Key of a service, "website" or empty.
	 * @param OutgoingEmail $email The email.
	 */
	private function send_through( string $way, OutgoingEmail $email ): void {
		if ( in_array( $way, array( '', EmailAccounts::WEBSITE ), true ) ) {
			$this->website->send( $email );
		} else {
			$this->accounts->send( $way, $email );
		}
	}
}
