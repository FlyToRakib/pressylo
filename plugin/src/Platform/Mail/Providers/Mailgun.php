<?php
/**
 * Emails through Mailgun.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail\Providers;

use Pressylo\Extension\EmailProvider;
use Pressylo\Platform\Mail\MailFailure;
use Pressylo\Platform\Mail\OutgoingEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its messages are signed with a key of the account.
 */
final class Mailgun extends EmailProvider {

	private const MOST_SECONDS = HOUR_IN_SECONDS;

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'mailgun';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Mailgun';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'api_key'     => array(
				'label'     => 'API key',
				'help'      => '',
				'is_secret' => true,
			),
			'domain'      => array(
				'label'     => __( 'Domain', 'pressylo' ),
				'help'      => __( 'The domain that you have set up there, e.g. mail.yourpaper.com.', 'pressylo' ),
				'is_secret' => false,
			),
			'region'      => array(
				'label'       => __( 'Region', 'pressylo' ),
				'help'        => __( 'Write "eu" if your account sends from Europe. Otherwise leave it empty.', 'pressylo' ),
				'is_secret'   => false,
				'is_optional' => true,
			),
			'signing_key' => array(
				'label'       => __( 'Signing key of the webhooks', 'pressylo' ),
				'help'        => __( 'Without it returned emails are not known.', 'pressylo' ),
				'is_secret'   => true,
				'is_optional' => true,
			),
		);
	}

	/**
	 * Asks whether these keys are right.
	 *
	 * @param array<string, string> $keys By name of the field.
	 * @throws MailFailure When they are not.
	 */
	public function check( array $keys ): void {
		$answer = $this->ask( 'GET', self::get_api( $keys ) . '/v4/domains/' . rawurlencode( $keys['domain'] ), array( 'Authorization' => self::sign_in( 'api', $keys['api_key'] ) ) );
		// A key that may only send may not read. The test email tells then.
		if ( ! in_array( $answer['status'], array( 200, 403 ), true ) ) {
			throw $this->refuse( $answer['status'], $answer['body']['message'] ?? '', is_key_wrong: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
	}

	/**
	 * The request that sends an email.
	 *
	 * @param OutgoingEmail         $email What.
	 * @param array<string, string> $keys  By name of the field.
	 * @return array{url: string, headers: array<string, string>, body: array<string, mixed>|string}
	 */
	protected function prepare( OutgoingEmail $email, array $keys ): array {
		$fields = array(
			'from'       => $email->get_sender(),
			'to'         => implode( ', ', $email->to ),
			'cc'         => implode( ', ', $email->copies ),
			'bcc'        => implode( ', ', $email->hidden ),
			'subject'    => $email->subject,
			'html'       => $email->html,
			'text'       => $email->text,
			'h:Reply-To' => $email->reply_to,
			'o:tracking' => 'no',
		);
		foreach ( $email->headers as $name => $value ) {
			$fields[ "h:{$name}" ] = $value;
		}
		$border = wp_generate_password( 32, false );
		$body   = '';
		foreach ( array_filter( $fields ) as $name => $value ) {
			$body .= "--{$border}\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
		}
		foreach ( $email->files as $file ) {
			$name  = str_replace( array( '"', "\r", "\n" ), '_', $file['name'] );
			$body .= "--{$border}\r\nContent-Disposition: form-data; name=\"attachment\"; filename=\"{$name}\"\r\nContent-Type: {$file['type']}\r\n\r\n{$file['content']}\r\n";
		}
		return array(
			'url'     => self::get_api( $keys ) . '/v3/' . rawurlencode( $keys['domain'] ) . '/messages',
			'headers' => array(
				'Authorization' => self::sign_in( 'api', $keys['api_key'] ),
				'Content-Type'  => "multipart/form-data; boundary={$border}",
			),
			'body'    => "{$body}--{$border}--\r\n",
		);
	}

	/**
	 * What the service says about an email.
	 *
	 * @param array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string} $answer Its answer.
	 * @return MailFailure|null Null when it has taken it.
	 */
	protected function find_refusal( array $answer ): ?MailFailure {
		if ( 200 !== $answer['status'] ) {
			return $this->refuse( $answer['status'], $answer['body']['message'] ?? $answer['text'], is_quota_over: in_array( $answer['status'], array( 402, 420 ), true ), is_key_wrong: 401 === $answer['status'] );
		}
		return null;
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In Mailgun, open "Webhooks" of your domain. Add this address for permanent failure and spam complaints, and enter the signing key here.', 'pressylo' );
	}

	/**
	 * Reads a message about returned emails and complaints.
	 *
	 * @param array<string, string> $headers By name in small letters.
	 * @param string                $body    As it came.
	 * @param array<string, string> $keys    By name of the field.
	 * @return list<array{kind: 'bounce'|'complaint', address: string}>|null
	 */
	public function read_events( array $headers, string $body, array $keys ): ?array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everything is in the text.
		$message = json_decode( $body, true );
		$proof   = $message['signature'] ?? array();
		$time    = (string) ( $proof['timestamp'] ?? '' );
		$key     = $keys['signing_key'] ?? '';
		if ( '' === $key || abs( time() - (int) $time ) > self::MOST_SECONDS || ! hash_equals( hash_hmac( 'sha256', $time . ( $proof['token'] ?? '' ), $key ), (string) ( $proof['signature'] ?? '' ) ) ) {
			return null;
		}
		$event   = $message['event-data'] ?? array();
		$is_hard = 'failed' === ( $event['event'] ?? '' ) && 'permanent' === ( $event['severity'] ?? '' );
		return $is_hard || 'complained' === ( $event['event'] ?? '' ) ? array(
			array(
				'kind'    => $is_hard ? 'bounce' : 'complaint',
				'address' => (string) ( $event['recipient'] ?? '' ),
			),
		) : array();
	}

	/**
	 * Where the account lives.
	 *
	 * @param array<string, string> $keys By name of the field.
	 */
	private static function get_api( array $keys ): string {
		return 'eu' === strtolower( $keys['region'] ?? '' ) ? 'https://api.eu.mailgun.net' : 'https://api.mailgun.net';
	}
}
