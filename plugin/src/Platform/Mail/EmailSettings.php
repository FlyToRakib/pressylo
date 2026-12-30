<?php
/**
 * Sender, mail server and speed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings of the section "email".
 */
final class EmailSettings {

	public const SECTION = 'email';

	private const METHOD_SMTP = 'smtp';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Where they are kept.
	 * @param Brand              $brand    Name of the publication.
	 */
	public function __construct(
		private readonly SettingsRepository $settings,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Fields of the section.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text = static fn( int $most ): array => array(
			'type'      => 'string',
			'maxLength' => $most,
			'default'   => '',
		);
		return array(
			'type'       => 'object',
			'properties' => array(
				'sender_name'       => $text( 100 ),
				'from_address'      => $text( 190 ),
				'reply_address'     => $text( 190 ),
				'sending_method'    => array(
					'type'    => 'string',
					'enum'    => array( 'wordpress', self::METHOD_SMTP ), // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- A value, not the name.
					'default' => 'wordpress', // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- A value, not the name.
				),
				'smtp_host'         => $text( 253 ),
				'smtp_port'         => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 65535,
					'default' => 587,
				),
				'smtp_encryption'   => array(
					'type'    => 'string',
					'enum'    => array( 'starttls', 'ssl', 'none' ),
					'default' => 'starttls',
				),
				'smtp_username'     => $text( 190 ),
				'smtp_password'     => array( 'writeOnly' => true ) + $text( 500 ),
				'is_for_all_emails' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'emails_per_minute' => array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 1000,
					'default' => 60,
				),
			),
		);
	}

	/**
	 * Whether Pressylo itself speaks with a mail server.
	 */
	public function uses_own_server(): bool {
		return self::METHOD_SMTP === $this->get( 'sending_method' ) && '' !== $this->get( 'smtp_host' );
	}

	/**
	 * Whether emails of WordPress and other plugins use the same server.
	 */
	public function is_for_all_emails(): bool {
		return true === $this->get( 'is_for_all_emails' );
	}

	/**
	 * The mail server.
	 *
	 * @return array{host: string, port: int, encryption: string, username: string, password: string}
	 */
	public function get_server(): array {
		return array(
			'host'       => (string) $this->get( 'smtp_host' ),
			'port'       => (int) $this->get( 'smtp_port' ),
			'encryption' => (string) $this->get( 'smtp_encryption' ),
			'username'   => (string) $this->get( 'smtp_username' ),
			'password'   => $this->settings->get_secret( self::SECTION, 'smtp_password' ),
		);
	}

	/**
	 * Name that people see as the sender.
	 */
	public function get_sender_name(): string {
		$name = (string) $this->get( 'sender_name' );
		return '' === $name ? $this->brand->get_name() : $name;
	}

	/**
	 * Address that emails come from. Empty means the one of WordPress.
	 */
	public function get_from_address(): string {
		$address = self::clean_address( (string) $this->get( 'from_address' ) );
		// Most mail servers only accept the address of the mailbox itself.
		return '' === $address && $this->uses_own_server() ? self::clean_address( (string) $this->get( 'smtp_username' ) ) : $address;
	}

	/**
	 * Address that gets the answers, or empty.
	 */
	public function get_reply_address(): string {
		return self::clean_address( (string) $this->get( 'reply_address' ) );
	}

	/**
	 * Most emails in one minute. 0 means as many as possible.
	 */
	public function get_minute_limit(): int {
		return (int) $this->get( 'emails_per_minute' );
	}

	/**
	 * Looks at new settings before they are saved.
	 *
	 * @param array<string, mixed> $values  What was sent.
	 * @param array<string, mixed> $current What is saved now, without passwords.
	 * @throws ActionException When something is wrong.
	 */
	public static function check( array $values, array $current ): void {
		$problems = array();
		foreach ( array( 'from_address', 'reply_address' ) as $name ) {
			if ( '' !== ( $values[ $name ] ?? '' ) && ! is_email( $values[ $name ] ) ) {
				$problems[ $name ] = __( 'This is not an email address.', 'pressylo' );
			}
		}
		$new = $values + $current;
		if ( self::METHOD_SMTP === $new['sending_method'] ) {
			$problems['smtp_host'] = '' === $new['smtp_host'] ? __( 'Enter the name of the mail server.', 'pressylo' ) : MailServer::find_address_problem( $new['smtp_host'], $new['smtp_encryption'] );
		}
		// Otherwise somebody could let the saved password be sent to a server of their own.
		if ( ! isset( $values['smtp_password'] ) && '' !== $new['smtp_username'] && self::is_other_server( $new, $current ) ) {
			$problems['smtp_password'] = __( 'Enter the password again, because the server or the username has changed.', 'pressylo' );
		}
		$problems = array_filter( $problems );
		if ( $problems ) {
			throw ActionException::invalid_input( $problems ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Encoded by REST.
		}
	}

	/**
	 * Whether the saved password belongs to another server.
	 *
	 * @param array<string, mixed> $wanted  New settings.
	 * @param array<string, mixed> $current Saved settings.
	 */
	private static function is_other_server( array $wanted, array $current ): bool {
		foreach ( array( 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username' ) as $name ) {
			if ( $wanted[ $name ] !== $current[ $name ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * One setting.
	 *
	 * @param string $name Its name.
	 */
	private function get( string $name ): mixed {
		return $this->settings->get( self::SECTION )[ $name ];
	}

	/**
	 * A valid address, or empty.
	 *
	 * @param string $address What was entered.
	 */
	private static function clean_address( string $address ): string {
		return is_email( $address ) ? $address : '';
	}
}
