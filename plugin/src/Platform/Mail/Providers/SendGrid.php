<?php
/**
 * Emails through SendGrid.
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
 * Its messages are signed with a key of theirs.
 */
final class SendGrid extends EmailProvider {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'sendgrid';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'SendGrid';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'api_key'          => array(
				'label'     => 'API key',
				'help'      => __( 'With the right "Mail Send".', 'pressylo' ),
				'is_secret' => true,
			),
			'region'           => array(
				'label'       => __( 'Region', 'pressylo' ),
				'help'        => __( 'Write "eu" if your account sends from Europe. Otherwise leave it empty.', 'pressylo' ),
				'is_secret'   => false,
				'is_optional' => true,
			),
			'verification_key' => array(
				'label'       => __( 'Verification key of the webhook', 'pressylo' ),
				'help'        => __( 'From "Signed Event Webhook". Without it returned emails are not known.', 'pressylo' ),
				'is_secret'   => false,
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
		$answer = $this->ask( 'GET', self::get_api( $keys ) . '/v3/scopes', array( 'Authorization' => "Bearer {$keys['api_key']}" ) );
		if ( 200 !== $answer['status'] ) {
			throw $this->refuse( $answer['status'], $answer['body']['errors'][0]['message'] ?? '', is_key_wrong: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
		if ( ! in_array( 'mail.send', (array) ( $answer['body']['scopes'] ?? array() ), true ) ) {
			throw new MailFailure( esc_html__( 'This key may not send emails. Give it the right "Mail Send".', 'pressylo' ) );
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
		$list    = static fn( array $addresses ): array => array_map( static fn( string $address ): array => array( 'email' => $address ), $addresses );
		$content = array();
		foreach ( array(
			'text/plain' => $email->text,
			'text/html'  => $email->html,
		) as $type => $value ) {
			if ( '' !== $value ) {
				$content[] = array(
					'type'  => $type,
					'value' => $value,
				);
			}
		}
		return array(
			'url'     => self::get_api( $keys ) . '/v3/mail/send',
			'headers' => array( 'Authorization' => "Bearer {$keys['api_key']}" ),
			'body'    => array_filter(
				array(
					'personalizations' => array(
						array_filter(
							array(
								'to'  => $list( $email->to ),
								'cc'  => $list( $email->copies ),
								'bcc' => $list( $email->hidden ),
							)
						),
					),
					'from'             => array_filter(
						array(
							'email' => $email->from_address,
							'name'  => $email->from_name,
						)
					),
					'reply_to'         => '' === $email->reply_to ? array() : array( 'email' => $email->reply_to ),
					'subject'          => $email->subject,
					'content'          => $content,
					'headers'          => $email->headers,
					'attachments'      => $email->describe_files( 'filename', 'content', 'type' ),
				)
			) + array(
				'tracking_settings' => array(
					'click_tracking'        => array( 'enable' => false ),
					'open_tracking'         => array( 'enable' => false ),
					'subscription_tracking' => array( 'enable' => false ),
				),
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
			$words   = (string) ( $answer['body']['errors'][0]['message'] ?? '' );
			$is_full = str_contains( $words, 'credits exceeded' );
			return $this->refuse( $answer['status'], $words, is_quota_over: $is_full, is_key_wrong: 401 === $answer['status'] && ! $is_full );
		}
		return null;
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In SendGrid, open "Settings", "Mail Settings", "Event Webhook". Add this address, choose bounced and spam reports, switch the signature on, and enter its key here.', 'pressylo' );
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
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- This is how the signature is sent.
		$signature = base64_decode( $headers['x-twilio-email-event-webhook-signature'] ?? '', true );
		$key       = (string) preg_replace( '/\s+|-----[A-Z ]+-----/', '', $keys['verification_key'] ?? '' );
		$public    = '' === $key ? false : openssl_pkey_get_public( "-----BEGIN PUBLIC KEY-----\n" . chunk_split( $key, 64, "\n" ) . "-----END PUBLIC KEY-----\n" );
		if ( ! $signature || ! $public || 1 !== openssl_verify( ( $headers['x-twilio-email-event-webhook-timestamp'] ?? '' ) . $body, $signature, $public, OPENSSL_ALGO_SHA256 ) ) {
			return null;
		}
		$events = array();
		foreach ( (array) json_decode( $body, true ) as $message ) {
			$kind = $message['event'] ?? '';
			// "blocked" is only a problem of today.
			if ( 'spamreport' === $kind || ( 'bounce' === $kind && 'blocked' !== ( $message['type'] ?? '' ) ) ) {
				$events[] = array(
					'kind'    => 'bounce' === $kind ? 'bounce' : 'complaint',
					'address' => (string) ( $message['email'] ?? '' ),
				);
			}
		}
		return $events;
	}

	/**
	 * Where the account lives.
	 *
	 * @param array<string, string> $keys By name of the field.
	 */
	private static function get_api( array $keys ): string {
		return 'eu' === strtolower( $keys['region'] ?? '' ) ? 'https://api.eu.sendgrid.com' : 'https://api.sendgrid.com';
	}
}
