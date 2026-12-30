<?php
/**
 * Emails through Resend.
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
 * Its messages are signed in the way of Svix.
 */
final class Resend extends EmailProvider {

	private const API          = 'https://api.resend.com';
	private const MOST_SECONDS = 5 * MINUTE_IN_SECONDS;

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'resend';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Resend';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'api_key'        => array(
				'label'     => 'API key',
				'help'      => __( 'The right to send is enough.', 'pressylo' ),
				'is_secret' => true,
			),
			'signing_secret' => array(
				'label'       => __( 'Signing secret of the webhook', 'pressylo' ),
				'help'        => __( 'Begins with whsec_. Without it returned emails are not known.', 'pressylo' ),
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
		$answer = $this->ask( 'GET', self::API . '/domains?limit=1', array( 'Authorization' => "Bearer {$keys['api_key']}" ) );
		// A key that may only send may not read. Then it is right, too.
		if ( 200 !== $answer['status'] && 'restricted_api_key' !== ( $answer['body']['name'] ?? '' ) ) {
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
		return array(
			'url'     => self::API . '/emails',
			'headers' => array( 'Authorization' => "Bearer {$keys['api_key']}" ),
			'body'    => array_filter(
				array(
					'from'        => $email->get_sender(),
					'to'          => $email->to,
					'cc'          => $email->copies,
					'bcc'         => $email->hidden,
					'reply_to'    => $email->reply_to,
					'subject'     => $email->subject,
					'html'        => $email->html,
					'text'        => $email->text,
					'headers'     => $email->headers,
					'attachments' => $email->describe_files( 'filename', 'content', 'content_type' ),
				)
			),
		);
	}

	/**
	 * What the service says about an email.
	 *
	 * @param array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string} $answer Its answer.
	 * @return MailFailure|null Null when it has taken it.
	 */
	protected function find_refusal( array $answer ): ?MailFailure {
		if ( $answer['status'] >= 300 ) {
			return $this->refuse( $answer['status'], $answer['body']['message'] ?? '', is_key_wrong: 401 === $answer['status'] || 'suspended_api_key' === ( $answer['body']['name'] ?? '' ) );
		}
		return null;
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In Resend, open "Webhooks". Add this address, choose email.bounced and email.complained, and enter the signing secret here.', 'pressylo' );
	}

	/**
	 * Reads a message about returned emails and complaints.
	 *
	 * @param array<string, string> $headers By name in small letters.
	 * @param string                $body    As it came.
	 * @param array<string, string> $keys    By name of the field.
	 * @return list<array{kind: 'bounce'|'complaint', address: string}>|null
	 */
	public function read_events( array $headers, string $body, array $keys ): ?array {
		$time = $headers['svix-timestamp'] ?? '';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- This is how the signature is sent.
		$secret = (string) base64_decode( (string) preg_replace( '/^whsec_/', '', $keys['signing_secret'] ?? '' ), true );
		if ( '' === $secret || abs( time() - (int) $time ) > self::MOST_SECONDS ) {
			return null;
		}
		$right = 'v1,' . base64_encode( hash_hmac( 'sha256', ( $headers['svix-id'] ?? '' ) . ".{$time}.{$body}", $secret, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by the signature.
		$is_ok = false;
		foreach ( explode( ' ', $headers['svix-signature'] ?? '' ) as $signature ) {
			$is_ok = hash_equals( $right, $signature ) || $is_ok;
		}
		if ( ! $is_ok ) {
			return null;
		}
		$message  = json_decode( $body, true );
		$type     = $message['type'] ?? '';
		$is_final = 'email.bounced' === $type && 'Permanent' === ( $message['data']['bounce']['type'] ?? '' );
		if ( ! $is_final && 'email.complained' !== $type ) {
			return array();
		}
		return array_map(
			static fn( mixed $address ): array => array(
				'kind'    => $is_final ? 'bounce' : 'complaint',
				'address' => (string) $address,
			),
			array_values( (array) ( $message['data']['to'] ?? array() ) )
		);
	}
}
