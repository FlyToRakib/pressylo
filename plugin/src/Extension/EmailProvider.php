<?php
/**
 * A service that sends emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Mail\MailFailure;
use Pressylo\Platform\Mail\OutgoingEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add one with the action "pressylo_register_email_providers". It speaks HTTPS,
 * so it also works where a hosting company blocks mail servers.
 */
abstract class EmailProvider implements Registrable {

	private const MOST_SECONDS = 20;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Sends requests.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * Name of the service.
	 */
	abstract public function get_label(): string;

	/**
	 * What a person enters. "is_secret" is never shown again. "is_optional" may stay empty.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	abstract public function get_fields(): array;

	/**
	 * Asks the service whether these keys are right.
	 *
	 * @param array<string, string> $keys By name of the field.
	 * @throws MailFailure When they are not.
	 */
	abstract public function check( array $keys ): void;

	/**
	 * Sends one email.
	 *
	 * @param OutgoingEmail         $email What.
	 * @param array<string, string> $keys  By name of the field.
	 * @throws MailFailure When it was not taken, or when nobody knows.
	 */
	abstract public function send( OutgoingEmail $email, array $keys ): void;

	/**
	 * How a person tells the service our address for returned emails. Empty when
	 * the service has nothing like this.
	 */
	public function get_event_help(): string {
		return '';
	}

	/**
	 * Reads a message of the service about returned emails and complaints.
	 *
	 * @param array<string, string> $headers By name in small letters.
	 * @param string                $body    As it came.
	 * @param array<string, string> $keys    By name of the field.
	 * @return list<array{kind: 'bounce'|'complaint', address: string}>|null Null when the signature is wrong.
	 */
	public function read_events( array $headers, string $body, array $keys ): ?array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- For the services that have it.
		return null;
	}

	/**
	 * One request.
	 *
	 * @param string                      $method     GET or POST.
	 * @param string                      $url        Full address.
	 * @param array<string, string>       $headers    Headers by name.
	 * @param array<string, mixed>|string $body       Values that are sent as JSON, or text.
	 * @param bool                        $is_sending Whether it sends an email. Without an answer nobody knows what happened then.
	 * @return array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string}
	 * @throws MailFailure When there was no answer.
	 */
	final protected function ask( string $method, string $url, array $headers = array(), array|string $body = '', bool $is_sending = false ): array {
		if ( is_array( $body ) ) {
			$headers['Content-Type'] = 'application/json';
			$body                    = (string) wp_json_encode( $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		try {
			$answer = $this->client->request( 'email_' . $this->get_key(), $method, $url, $headers + array( 'Accept' => 'application/json' ), $body, self::MOST_SECONDS );
		} catch ( OutsideRequestException $error ) {
			if ( $is_sending && $error->is_unclear ) {
				throw new MailFailure( esc_html__( 'The provider did not answer. Nobody knows whether the email was sent, so it is not sent again by itself.', 'pressylo' ), is_unclear: true );
			}
			throw new MailFailure( $error->getMessage(), wants_reserve: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
		$values = json_decode( $answer['body'], true );
		return array(
			'status'  => $answer['status'],
			'headers' => $answer['headers'],
			'body'    => is_array( $values ) ? $values : array(),
			'text'    => $answer['body'],
		);
	}

	/**
	 * The service has refused something.
	 *
	 * @param int    $status           Its status.
	 * @param mixed  $words            What it says.
	 * @param bool   $is_address_wrong Whether nothing arrives at the address.
	 * @param bool   $is_quota_over    Whether it takes no more emails at the moment.
	 * @param bool   $is_key_wrong     Whether it does not know the key any more.
	 */
	final protected function refuse( int $status, mixed $words, bool $is_address_wrong = false, bool $is_quota_over = false, bool $is_key_wrong = false ): MailFailure {
		$words = is_string( $words ) && '' !== $words ? wp_strip_all_tags( $words ) : (string) $status;
		/* translators: 1: name of a service, 2: its words. */
		return new MailFailure( sprintf( __( '%1$s says: %2$s', 'pressylo' ), $this->get_label(), mb_substr( $words, 0, 300 ) ), $is_address_wrong, $is_quota_over || $is_key_wrong || 429 === $status, false, $is_key_wrong );
	}

	/**
	 * Name and password for the header "Authorization".
	 *
	 * @param string $name     The name.
	 * @param string $password The password.
	 */
	final protected static function sign_in( string $name, string $password ): string {
		return 'Basic ' . base64_encode( "{$name}:{$password}" ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by HTTP.
	}
}
