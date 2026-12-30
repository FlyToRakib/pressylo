<?php
/**
 * Writes an email as one text.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the mail program of WordPress. For the services that take a whole email.
 */
final class MimeWriter {

	/**
	 * Loads the mail program of WordPress. It is only there when needed.
	 */
	public static function load(): void {
		require_once ABSPATH . 'wp-includes/PHPMailer/PHPMailer.php';
		require_once ABSPATH . 'wp-includes/PHPMailer/SMTP.php';
		require_once ABSPATH . 'wp-includes/PHPMailer/Exception.php';
	}

	/**
	 * The email with all its headers.
	 *
	 * @param OutgoingEmail $email The email.
	 * @throws MailFailure When an address or header is wrong.
	 */
	public static function write( OutgoingEmail $email ): string {
		self::load();
		$mailer = new PHPMailer( true );
		// Lines then end as in the rules of the internet. Nothing is sent from here.
		$mailer->isSMTP();
		try {
			$mailer->setFrom( $email->from_address, $email->from_name, false );
			foreach ( $email->to as $address ) {
				$mailer->addAddress( $address );
			}
			foreach ( $email->copies as $address ) {
				$mailer->addCC( $address );
			}
			if ( '' !== $email->reply_to ) {
				$mailer->addReplyTo( $email->reply_to );
			}
			foreach ( $email->headers + ( $email->hidden ? array( 'Bcc' => implode( ', ', $email->hidden ) ) : array() ) as $name => $value ) {
				$mailer->addCustomHeader( $name, $value );
			}
			foreach ( $email->files as $file ) {
				$mailer->addStringAttachment( $file['content'], $file['name'], 'base64', $file['type'] );
			}
			// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own names.
			$mailer->CharSet  = 'UTF-8';
			$mailer->Encoding = 'base64';
			$mailer->XMailer  = ' ';
			$mailer->Subject  = $email->subject;
			$mailer->Body     = '' === $email->html ? $email->text : $email->html;
			$mailer->AltBody  = '' === $email->html ? '' : $email->text;
			// phpcs:enable
			$mailer->isHTML( '' !== $email->html );
			$mailer->preSend();
		} catch ( MailException $problem ) {
			throw new MailFailure( wp_strip_all_tags( $problem->getMessage() ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
		return $mailer->getSentMIMEMessage();
	}
}
