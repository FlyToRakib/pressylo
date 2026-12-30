<?php
/**
 * The mail server that the publication has entered.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Crypto\EncryptionException;
use Pressylo\Platform\Http\AddressGuard;
use PHPMailer\PHPMailer\PHPMailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects WordPress's own mail program with it.
 */
final class MailServer {

	private const MOST_SECONDS = 10;

	/**
	 * Why the last email could not use the server, or empty.
	 *
	 * @var string
	 */
	private string $problem = '';

	/**
	 * Whether Pressylo itself sends the next email.
	 *
	 * @var bool
	 */
	private bool $is_own_email = false;

	/**
	 * What is needed.
	 *
	 * @param EmailSettings $settings Server and password.
	 */
	public function __construct( private readonly EmailSettings $settings ) {
	}

	/**
	 * Tells WordPress's mail program which server to use. Runs before each email
	 * of the website.
	 *
	 * @param PHPMailer $mailer Program of WordPress.
	 */
	public function connect( PHPMailer $mailer ): void {
		$this->problem = '';
		if ( ! $this->settings->uses_own_server() || ( ! $this->is_own_email && ! $this->settings->is_for_all_emails() ) ) {
			return;
		}
		$server = array(
			'host'       => '',
			'port'       => 25,
			'encryption' => 'none',
			'username'   => '',
			'password'   => '',
		);
		try {
			$wanted        = $this->settings->get_server();
			$this->problem = self::find_address_problem( $wanted['host'], $wanted['encryption'] );
			// Otherwise there is no server. Other plugins must only see that the email failed.
			$server = '' === $this->problem ? $wanted : $server;
		} catch ( EncryptionException ) {
			$this->problem = __( 'The saved password of the mail server cannot be read any more. Please enter it again.', 'pressylo' );
		}
		$mailer->isSMTP();
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own names.
		$mailer->Host        = $server['host'];
		$mailer->Port        = $server['port'];
		$mailer->SMTPSecure  = self::get_encryption( $server['encryption'] );
		$mailer->SMTPAutoTLS = 'none' !== $server['encryption'];
		$mailer->SMTPAuth    = '' !== $server['username'];
		$mailer->Username    = $server['username'];
		$mailer->Password    = $server['password'];
		$mailer->Timeout     = self::MOST_SECONDS;
		// phpcs:enable
	}

	/**
	 * Before and after an email of Pressylo.
	 *
	 * @param bool $is_own_email Whether the next email is one of ours.
	 */
	public function expect_own_email( bool $is_own_email ): void {
		$this->is_own_email = $is_own_email;
		if ( $is_own_email ) {
			$this->problem = '';
		}
	}

	/**
	 * Whether Pressylo itself sends the next email.
	 */
	public function expects_own_email(): bool {
		return $this->is_own_email;
	}

	/**
	 * Why the last email could not use the server, or empty.
	 */
	public function get_problem(): string {
		return $this->problem;
	}

	/**
	 * Only servers on the internet, or the one on this machine.
	 *
	 * @param string $host       Name of the server.
	 * @param string $encryption "starttls", "ssl" or "none".
	 * @return string What to do in plain words. Empty when it can be used.
	 */
	public static function find_address_problem( string $host, string $encryption ): string {
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
			return 'none' === $encryption ? '' : __( 'For a mail server on this machine choose "None" as encryption.', 'pressylo' );
		}
		/**
		 * Mail servers inside a private network that may be used.
		 *
		 * @param list<string> $hosts Names or addresses.
		 */
		if ( in_array( $host, (array) apply_filters( 'pressylo_private_mail_servers', array() ), true ) ) {
			return '';
		}
		if ( 'none' === $encryption ) {
			return __( 'Without encryption only a server on this machine ("localhost") can be used. Otherwise others could read the emails and the password.', 'pressylo' );
		}
		$addresses = 1 === preg_match( '/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/iD', $host ) ? gethostbynamel( $host ) : false;
		if ( ! $addresses ) {
			return __( 'There is no server with this name.', 'pressylo' );
		}
		foreach ( $addresses as $address ) {
			if ( ! AddressGuard::is_public( $address ) ) {
				return __( 'This address belongs to a private network and is not allowed.', 'pressylo' );
			}
		}
		return '';
	}

	/**
	 * Name that PHPMailer uses.
	 *
	 * @param string $encryption "starttls", "ssl" or "none".
	 */
	private static function get_encryption( string $encryption ): string {
		return match ( $encryption ) {
			'starttls' => 'tls',
			'ssl'      => 'ssl',
			default    => '',
		};
	}
}
