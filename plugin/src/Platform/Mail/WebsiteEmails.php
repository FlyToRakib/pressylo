<?php
/**
 * Emails of WordPress and other plugins.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use PHPMailer\PHPMailer\PHPMailer;
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They go through the connected service, too, when the owner wants it.
 */
final class WebsiteEmails {

	/**
	 * What is needed.
	 *
	 * @param EmailSettings $settings What the owner wants.
	 * @param EmailAccounts $accounts Connected services.
	 * @param MailServer    $server   Knows whose email comes next.
	 * @param EmailSender   $sender   Chooses the way.
	 */
	public function __construct(
		private readonly EmailSettings $settings,
		private readonly EmailAccounts $accounts,
		private readonly MailServer $server,
		private readonly EmailSender $sender,
	) {
	}

	/**
	 * Gives WordPress another mail program for the next email. WordPress still
	 * reads headers and files itself.
	 *
	 * @global PHPMailer|null $phpmailer Mail program of WordPress.
	 *
	 * @param mixed $result Null when the email is still to be sent.
	 * @return mixed The same.
	 */
	public function prepare( mixed $result ): mixed {
		global $phpmailer;
		$is_for_us = null === $result && ! $this->server->expects_own_email() && $this->settings->is_for_all_emails() && '' !== $this->accounts->get_way( EmailAccounts::MAIN );
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress itself allows another program here.
		if ( $is_for_us ) {
			MimeWriter::load();
			$phpmailer = new ProviderMailer( $this->sender, $this->settings->get_from_address() );
		} elseif ( $phpmailer instanceof ProviderMailer ) {
			$phpmailer = null;
		}
		// phpcs:enable
		return $result;
	}
}
