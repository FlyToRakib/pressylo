<?php
/**
 * Mail program that hands emails to a service.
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
 * WordPress fills it as its own one. See WebsiteEmails.
 */
final class ProviderMailer extends PHPMailer {

	/**
	 * What is needed.
	 *
	 * @param EmailSender $sender       Chooses the way.
	 * @param string      $from_address Address that the service knows. Empty for the one of the email.
	 */
	public function __construct( private readonly EmailSender $sender, private readonly string $from_address ) {
		parent::__construct( true );
	}

	/**
	 * Hands the email over instead of sending it.
	 *
	 * @throws MailException When it was not taken.
	 */
	public function send(): bool {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own names.
		$is_page = self::CONTENT_TYPE_TEXT_HTML === $this->ContentType;
		$answers = array_values( $this->getReplyToAddresses() )[0][0] ?? null;
		$files   = array();
		foreach ( $this->getAttachments() as $file ) {
			$files[] = array(
				'name'    => (string) $file[2],
				'type'    => (string) $file[4],
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
				'content' => $file[5] ? (string) $file[0] : (string) file_get_contents( $file[0] ),
			);
		}
		$is_other = '' !== $this->from_address && 0 !== strcasecmp( $this->from_address, $this->From );
		if ( null === $answers && $is_other && Mailer::get_standard_address() !== $this->From ) {
			$answers = $this->From;
		}
		$email = new OutgoingEmail(
			array_column( $this->getToAddresses(), 0 ),
			$this->Subject,
			$is_page ? $this->Body : '',
			$is_page ? $this->AltBody : $this->Body,
			$this->FromName,
			$is_other ? $this->from_address : $this->From,
			(string) $answers,
			array_column( $this->getCustomHeaders(), 1, 0 ),
			copies: array_column( $this->getCcAddresses(), 0 ),
			hidden: array_column( $this->getBccAddresses(), 0 ),
			files: $files
		);
		// phpcs:enable
		try {
			$this->sender->send( $email );
		} catch ( MailFailure $failure ) {
			throw new MailException( $failure->getMessage(), self::STOP_CRITICAL ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- WordPress gives it to plugins as an error.
		}
		return true;
	}
}
