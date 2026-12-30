<?php
/**
 * Emails through Brevo.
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
 * It has no signature, so its messages are known by the secret in our address.
 */
final class Brevo extends EmailProvider {

	private const API = 'https://api.brevo.com/v3';

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'brevo';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Brevo';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'api_key' => array(
				'label'     => 'API key',
				'help'      => __( 'An API key (v3), not the key for SMTP.', 'pressylo' ),
				'is_secret' => true,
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
		$answer = $this->ask( 'GET', self::API . '/account', array( 'api-key' => $keys['api_key'] ) );
		if ( 200 !== $answer['status'] ) {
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
		$list = static fn( array $addresses ): array => array_map( static fn( string $address ): array => array( 'email' => $address ), $addresses );
		return array(
			'url'     => self::API . '/smtp/email',
			'headers' => array( 'api-key' => $keys['api_key'] ),
			'body'    => array_filter(
				array(
					'sender'      => array_filter(
						array(
							'email' => $email->from_address,
							'name'  => $email->from_name,
						)
					),
					'to'          => $list( $email->to ),
					'cc'          => $list( $email->copies ),
					'bcc'         => $list( $email->hidden ),
					'replyTo'     => '' === $email->reply_to ? array() : array( 'email' => $email->reply_to ),
					'subject'     => $email->subject,
					'htmlContent' => $email->html,
					'textContent' => $email->text,
					'headers'     => $email->headers,
					'attachment'  => $email->describe_files( 'name', 'content' ),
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
			return $this->refuse( $answer['status'], $answer['body']['message'] ?? '', is_quota_over: 402 === $answer['status'], is_key_wrong: in_array( $answer['status'], array( 401, 403 ), true ) );
		}
		return null;
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In Brevo, open "Transactional", "Settings", "Webhook". Add this address, and choose hard bounce, invalid email and complaint.', 'pressylo' );
	}

	/**
	 * Reads a message about returned emails and complaints.
	 *
	 * @param array<string, string> $headers By name in small letters.
	 * @param string                $body    As it came.
	 * @param array<string, string> $keys    By name of the field.
	 * @return list<array{kind: 'bounce'|'complaint', address: string}>
	 */
	public function read_events( array $headers, string $body, array $keys ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The secret in the address is checked before.
		$message = json_decode( $body, true );
		$kind    = array(
			'hard_bounce'   => 'bounce',
			'invalid_email' => 'bounce',
			'spam'          => 'complaint',
		)[ $message['event'] ?? '' ] ?? '';
		return '' === $kind ? array() : array(
			array(
				'kind'    => $kind,
				'address' => (string) ( $message['email'] ?? '' ),
			),
		);
	}
}
