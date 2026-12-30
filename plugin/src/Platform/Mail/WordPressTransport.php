<?php
/**
 * Sends an email with WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every SMTP plugin of the website works with it.
 */
final class WordPressTransport {

	/**
	 * What is needed.
	 *
	 * @param MailServer $server Knows why it could not be used.
	 */
	public function __construct( private readonly MailServer $server ) {
	}

	/**
	 * Sends one email.
	 *
	 * @param string                $recipient Email address.
	 * @param string                $subject   One line.
	 * @param string                $page      The email as a page.
	 * @param string                $text      The same as plain text.
	 * @param array<string, string> $own_headers Sender and address for answers.
	 * @throws MailFailure When it was not taken.
	 */
	public function send( string $recipient, string $subject, string $page, string $text, array $own_headers ): void {
		$reason  = '';
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		foreach ( $own_headers as $name => $value ) {
			$headers[] = "{$name}: {$value}";
		}
		$add_text = static function ( PHPMailer $mailer ) use ( $text ): void {
			$mailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own name.
		};
		$remember = static function ( WP_Error $error ) use ( &$reason ): void {
			$reason = $error->get_error_message();
		};
		$this->server->expect_own_email( true );
		add_action( 'phpmailer_init', $add_text );
		add_action( 'wp_mail_failed', $remember );
		try {
			$is_sent = wp_mail( $recipient, $subject, $page, $headers );
		} finally {
			$this->server->expect_own_email( false );
			remove_action( 'phpmailer_init', $add_text );
			remove_action( 'wp_mail_failed', $remember );
		}
		if ( ! $is_sent ) {
			$reason = '' === $this->server->get_problem() ? $reason : $this->server->get_problem();
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
			throw new MailFailure( '' === $reason ? __( 'The website could not send the email. Ask your hosting company, or enter a mail server.', 'pressylo' ) : wp_strip_all_tags( $reason ), 1 === preg_match( '/recipients failed|\b(550|551|553)\b|\b5\.1\.\d/i', $reason ) );
		}
	}
}
