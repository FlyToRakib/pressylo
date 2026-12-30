<?php
/**
 * An email, ready for the way out.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that a mail server or provider must know.
 */
final readonly class OutgoingEmail {

	/**
	 * What is sent.
	 *
	 * @param list<string>                                              $to           Email addresses.
	 * @param string                                                    $subject      One line.
	 * @param string                                                    $html         The email as a page. May be empty.
	 * @param string                                                    $text         The same as plain text.
	 * @param string                                                    $from_name    Name of the sender.
	 * @param string                                                    $from_address Address of the sender.
	 * @param string                                                    $reply_to     Who gets the answers, or empty.
	 * @param array<string, string>                                     $headers      More headers by name.
	 * @param bool                                                      $is_bulk      Whether many people get it, e.g. a newsletter.
	 * @param list<string>                                              $copies       Email addresses that everybody sees.
	 * @param list<string>                                              $hidden       Email addresses that nobody sees.
	 * @param list<array{name: string, type: string, content: string}> $files        Attached files.
	 */
	public function __construct(
		public array $to,
		public string $subject,
		public string $html,
		public string $text,
		public string $from_name,
		public string $from_address,
		public string $reply_to = '',
		public array $headers = array(),
		public bool $is_bulk = false,
		public array $copies = array(),
		public array $hidden = array(),
		public array $files = array(),
	) {
	}

	/**
	 * Name and address of the sender in one line.
	 */
	public function get_sender(): string {
		$name = trim( (string) preg_replace( '/[\r\n"<>\\\\]+/', ' ', $this->from_name ) );
		return '' === $name ? $this->from_address : "\"{$name}\" <{$this->from_address}>";
	}

	/**
	 * Attached files in the form that providers want.
	 *
	 * @param string $name    Their word for the name.
	 * @param string $content Their word for the content.
	 * @param string $type    Their word for the type. Empty when they find it themselves.
	 * @return list<array<string, string>>
	 */
	public function describe_files( string $name, string $content, string $type = '' ): array {
		return array_map(
			static fn( array $file ): array => array(
				$name    => $file['name'],
				$content => base64_encode( $file['content'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Files are sent in this form.
			) + ( '' === $type ? array() : array( $type => $file['type'] ) ),
			$this->files
		);
	}
}
