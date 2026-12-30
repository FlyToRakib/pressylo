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
	 * @param OutgoingEmail $email The email.
	 * @throws MailFailure When it was not taken.
	 */
	public function send( OutgoingEmail $email ): void {
		$reason  = '';
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		foreach ( array_filter(
			array(
				'From'     => trim( (string) preg_replace( '/[\r\n"<>,;:]+/', ' ', $email->from_name ) ) . " <{$email->from_address}>",
				'Reply-To' => $email->reply_to,
			)
		) + $email->headers as $name => $value ) {
			$headers[] = "{$name}: {$value}";
		}
		$add_text = static function ( PHPMailer $mailer ) use ( $email ): void {
			$mailer->AltBody = $email->text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own name.
		};
		$remember = static function ( WP_Error $error ) use ( &$reason ): void {
			$reason = $error->get_error_message();
		};
		$this->server->expect_own_email( true );
		add_action( 'phpmailer_init', $add_text );
		add_action( 'wp_mail_failed', $remember );
		try {
			$is_sent = wp_mail( 1 === count( $email->to ) ? $email->to[0] : $email->to, $email->subject, $email->html, $headers );
		} finally {
			$this->server->expect_own_email( false );
			remove_action( 'phpmailer_init', $add_text );
			remove_action( 'wp_mail_failed', $remember );
		}
		if ( ! $is_sent ) {
			$problem = $this->server->get_problem();
			$reason  = '' === $problem ? $reason : $problem;
			// Without a connection it was surely not sent.
			$is_safe = '' !== $problem || 1 === preg_match( '/could not (connect|authenticate|instantiate)|connect\(\) failed/i', $reason );
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
			throw new MailFailure( '' === $reason ? __( 'The website could not send the email. Ask your hosting company, or enter a mail server.', 'pressylo' ) : wp_strip_all_tags( $reason ), 1 === preg_match( '/recipients failed|\b(550|551|553)\b|\b5\.1\.\d/i', $reason ), $is_safe );
		}
	}
}
