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
	 * The request that sends an email. It is always a POST.
	 *
	 * @param OutgoingEmail         $email What.
	 * @param array<string, string> $keys  By name of the field.
	 * @return array{url: string, headers: array<string, string>, body: array<string, mixed>|string}
	 * @throws MailFailure When the email itself is wrong.
	 */
	abstract protected function prepare( OutgoingEmail $email, array $keys ): array;

	/**
	 * What the service says about an email.
	 *
	 * @param array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string} $answer Its answer.
	 * @return MailFailure|null Null when it has taken it.
	 */
	abstract protected function find_refusal( array $answer ): ?MailFailure;

	/**
	 * Sends one email.
	 *
	 * @param OutgoingEmail         $email What.
	 * @param array<string, string> $keys  By name of the field.
	 * @throws MailFailure When it was not taken, or when nobody knows.
	 */
	final public function send( OutgoingEmail $email, array $keys ): void {
		$failure = $this->send_many( array( $email ), $keys )[0];
		if ( $failure ) {
			throw $failure;
		}
	}

	/**
	 * Sends several emails at the same time.
	 *
	 * @param list<OutgoingEmail>   $emails At most 20.
	 * @param array<string, string> $keys   By name of the field.
	 * @return list<MailFailure|null> In the same order. Null when it was taken.
	 */
	final public function send_many( array $emails, array $keys ): array {
		$requests = array();
		$results  = array_fill( 0, count( $emails ), null );
		foreach ( $emails as $place => $email ) {
			try {
				$requests[ $place ] = array( 'method' => 'POST' ) + self::encode( $this->prepare( $email, $keys ) );
			} catch ( MailFailure $failure ) {
				$results[ $place ] = $failure;
			}
		}
		foreach ( $this->client->request_many( 'email_' . $this->get_key(), $requests, self::MOST_SECONDS ) as $place => $answer ) {
			if ( $answer instanceof OutsideRequestException ) {
				$results[ $place ] = $answer->is_unclear
					? new MailFailure( __( 'The provider did not answer. Nobody knows whether the email was sent, so it is not sent again by itself.', 'pressylo' ), is_unclear: true )
					: new MailFailure( $answer->getMessage(), wants_reserve: true );
			} else {
				$results[ $place ] = $this->find_refusal( self::read( $answer ) );
			}
		}
		return array_values( $results );
	}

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
	 * A request as it goes out.
	 *
	 * @param array{url: string, headers: array<string, string>, body: array<string, mixed>|string} $request Values become JSON.
	 * @return array{url: string, headers: array<string, string>, body: string}
	 */
	private static function encode( array $request ): array {
		$request['headers'] += array( 'Accept' => 'application/json' );
		if ( is_array( $request['body'] ) ) {
			$request['headers']['Content-Type'] = 'application/json';
			$request['body']                    = (string) wp_json_encode( $request['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		return $request;
	}

	/**
	 * An answer with its values.
	 *
	 * @param array{status: int, headers: array<string, string>, body: string} $answer The answer.
	 * @return array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string}
	 */
	private static function read( array $answer ): array {
		$values = json_decode( $answer['body'], true );
		return array(
			'status'  => $answer['status'],
			'headers' => $answer['headers'],
			'body'    => is_array( $values ) ? $values : array(),
			'text'    => $answer['body'],
		);
	}

	/**
	 * A question to the service. It sends no email.
	 *
	 * @param string                      $method  GET or POST.
	 * @param string                      $url     Full address.
	 * @param array<string, string>       $headers Headers by name.
	 * @param array<string, mixed>|string $body    Values that are sent as JSON, or text.
	 * @return array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string}
	 * @throws MailFailure When there was no answer.
	 */
	final protected function ask( string $method, string $url, array $headers = array(), array|string $body = '' ): array {
		$request = self::encode( compact( 'url', 'headers', 'body' ) );
		try {
			return self::read( $this->client->request( 'email_' . $this->get_key(), $method, $url, $request['headers'], $request['body'], self::MOST_SECONDS ) );
		} catch ( OutsideRequestException $error ) {
			throw new MailFailure( $error->getMessage(), wants_reserve: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
	}

	/**
	 * The service has refused something.
	 *
	 * @param int   $status           Its status.
	 * @param mixed $words            What it says.
	 * @param bool  $is_address_wrong Whether nothing arrives at the address.
	 * @param bool  $is_quota_over    Whether it takes no more emails at the moment.
	 * @param bool  $is_key_wrong     Whether it does not know the key any more.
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
