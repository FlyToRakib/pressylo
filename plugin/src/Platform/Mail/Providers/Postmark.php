<?php
/**
 * Emails through Postmark.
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
final class Postmark extends EmailProvider {

	private const API = 'https://api.postmarkapp.com';

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'postmark';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Postmark';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'server_token' => array(
				'label'     => 'Server API token',
				'help'      => '',
				'is_secret' => true,
			),
			'bulk_stream'  => array(
				'label'       => __( 'Message stream for newsletters', 'pressylo' ),
				'help'        => __( 'Postmark wants newsletters in a stream of the kind "Broadcast". Empty means "broadcast".', 'pressylo' ),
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
		$answer = $this->ask( 'GET', self::API . '/server', array( 'X-Postmark-Server-Token' => $keys['server_token'] ) );
		if ( 200 !== $answer['status'] ) {
			throw $this->refuse( $answer['status'], $answer['body']['Message'] ?? '', is_key_wrong: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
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
		$headers = array();
		foreach ( $email->headers as $name => $value ) {
			$headers[] = array(
				'Name'  => $name,
				'Value' => $value,
			);
		}
		$stream = ( $keys['bulk_stream'] ?? '' ) === '' ? 'broadcast' : $keys['bulk_stream'];
		return array(
			'url'     => self::API . '/email',
			'headers' => array( 'X-Postmark-Server-Token' => $keys['server_token'] ),
			'body'    => array_filter(
				array(
					'From'          => $email->get_sender(),
					'To'            => implode( ',', $email->to ),
					'Cc'            => implode( ',', $email->copies ),
					'Bcc'           => implode( ',', $email->hidden ),
					'ReplyTo'       => $email->reply_to,
					'Subject'       => $email->subject,
					'HtmlBody'      => $email->html,
					'TextBody'      => $email->text,
					'Headers'       => $headers,
					'Attachments'   => $email->describe_files( 'Name', 'Content', 'ContentType' ),
					'MessageStream' => $email->is_bulk ? $stream : 'outbound',
					'TrackLinks'    => 'None',
				)
			) + array( 'TrackOpens' => false ),
		);
	}

	/**
	 * What the service says about an email.
	 *
	 * @param array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string} $answer Its answer.
	 * @return MailFailure|null Null when it has taken it.
	 */
	protected function find_refusal( array $answer ): ?MailFailure {
		$code   = (int) ( $answer['body']['ErrorCode'] ?? 0 );
		if ( 200 !== $answer['status'] || 0 !== $code ) {
			// 406: Postmark has stopped the address. 412 and 413: the account may not send yet.
			return $this->refuse( $answer['status'], $answer['body']['Message'] ?? '', 406 === $code, in_array( $code, array( 405, 412, 413 ), true ), 401 === $answer['status'] );
		}
		return null;
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In Postmark, open your message stream, "Webhooks". Add this address, and choose bounce and spam complaint.', 'pressylo' );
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
		$kind    = $message['RecordType'] ?? '';
		$is_hard = 'Bounce' === $kind && ( in_array( $message['Type'] ?? '', array( 'HardBounce', 'BadEmailAddress' ), true ) || true === ( $message['Inactive'] ?? false ) );
		return $is_hard || 'SpamComplaint' === $kind ? array(
			array(
				'kind'    => $is_hard ? 'bounce' : 'complaint',
				'address' => (string) ( $message['Email'] ?? '' ),
			),
		) : array();
	}
}
