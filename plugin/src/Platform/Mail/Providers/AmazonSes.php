<?php
/**
 * Emails through Amazon SES.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail\Providers;

use Pressylo\Extension\EmailProvider;
use Pressylo\Platform\Mail\MailFailure;
use Pressylo\Platform\Mail\MimeWriter;
use Pressylo\Platform\Mail\OutgoingEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Requests are signed with signature version 4. Its messages come through Amazon SNS.
 */
final class AmazonSes extends EmailProvider {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'amazon_ses';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Amazon SES';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'region'            => array(
				'label'     => __( 'Region', 'pressylo' ),
				'help'      => __( 'For example eu-west-1.', 'pressylo' ),
				'is_secret' => false,
			),
			'access_key_id'     => array(
				'label'     => 'Access key ID',
				'help'      => __( 'Of a user with the rights ses:SendEmail and ses:GetAccount.', 'pressylo' ),
				'is_secret' => false,
			),
			'secret_access_key' => array(
				'label'     => 'Secret access key',
				'help'      => '',
				'is_secret' => true,
			),
			'topic_arn'         => array(
				'label'       => __( 'SNS topic for returned emails', 'pressylo' ),
				'help'        => __( 'Its full name, which begins with arn:aws:sns. Without it returned emails are not known.', 'pressylo' ),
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
		if ( 1 !== preg_match( '/^[a-z]{2}(-[a-z]+)+-\d{1,2}$/D', $keys['region'] ) ) {
			throw new MailFailure( esc_html__( 'The region looks like eu-west-1.', 'pressylo' ) );
		}
		$request = $this->sign( 'GET', '/v2/email/account', $keys, '' );
		$answer  = $this->ask( 'GET', $request['url'], $request['headers'] );
		if ( 200 !== $answer['status'] ) {
			throw $this->refuse( $answer['status'], $answer['body']['message'] ?? $answer['body']['Message'] ?? '', is_key_wrong: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
		if ( false === ( $answer['body']['ProductionAccessEnabled'] ?? true ) ) {
			throw new MailFailure( esc_html__( 'Your account at Amazon is still in the sandbox, so readers would get nothing. Ask Amazon for "production access" first.', 'pressylo' ) );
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
		$body = (string) wp_json_encode( array( 'Content' => array( 'Raw' => array( 'Data' => base64_encode( MimeWriter::write( $email ) ) ) ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Amazon wants emails in this form.
		return $this->sign( 'POST', '/v2/email/outbound-emails', $keys, $body );
	}

	/**
	 * What the service says about an email.
	 *
	 * @param array{status: int, headers: array<string, string>, body: array<string, mixed>, text: string} $answer Its answer.
	 * @return MailFailure|null Null when it has taken it.
	 */
	protected function find_refusal( array $answer ): ?MailFailure {
		if ( 200 !== $answer['status'] ) {
			$kind = (string) strtok( $answer['headers']['x-amzn-errortype'] ?? '', ':' );
			return $this->refuse( $answer['status'], $answer['body']['message'] ?? $answer['body']['Message'] ?? $kind, is_quota_over: in_array( $kind, array( 'TooManyRequestsException', 'ThrottlingException', 'LimitExceededException', 'SendingPausedException', 'AccountSuspendedException' ), true ), is_key_wrong: 403 === $answer['status'] );
		}
		return null;
	}

	/**
	 * Signs a request.
	 *
	 * @param string                $method GET or POST.
	 * @param string                $path   Its path.
	 * @param array<string, string> $keys   By name of the field.
	 * @param string                $body   What is sent.
	 * @return array{url: string, headers: array<string, string>, body: string}
	 */
	private function sign( string $method, string $path, array $keys, string $body ): array {
		$host  = "email.{$keys['region']}.amazonaws.com"; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The API that sends emails. No file is loaded from there.
		$time  = gmdate( 'Ymd\\THis\\Z' );
		$names = 'content-type;host;x-amz-date';
		$scope = substr( $time, 0, 8 ) . "/{$keys['region']}/ses/aws4_request";
		$whole = implode( "\n", array( $method, $path, '', 'content-type:application/json', "host:{$host}", "x-amz-date:{$time}", '', $names, hash( 'sha256', $body ) ) );
		$key   = "AWS4{$keys['secret_access_key']}";
		foreach ( explode( '/', $scope ) as $part ) {
			$key = hash_hmac( 'sha256', $part, $key, true );
		}
		$signature = hash_hmac( 'sha256', "AWS4-HMAC-SHA256\n{$time}\n{$scope}\n" . hash( 'sha256', $whole ), $key );
		return array(
			'url'     => "https://{$host}{$path}",
			'headers' => array(
				'Content-Type'  => 'application/json',
				'X-Amz-Date'    => $time,
				'Authorization' => "AWS4-HMAC-SHA256 Credential={$keys['access_key_id']}/{$scope}, SignedHeaders={$names}, Signature={$signature}",
			),
			'body'    => $body,
		);
	}

	/**
	 * How a person tells the service our address.
	 */
	public function get_event_help(): string {
		return __( 'In Amazon SNS, make a topic and add this address as an HTTPS subscription. In SES, choose the topic for bounces and complaints. Enter the name of the topic here first.', 'pressylo' );
	}

	/**
	 * Reads a message about returned emails and complaints.
	 *
	 * @param array<string, string> $headers By name in small letters.
	 * @param string                $body    As it came.
	 * @param array<string, string> $keys    By name of the field.
	 * @return list<array{kind: 'bounce'|'complaint', address: string}>|null
	 */
	public function read_events( array $headers, string $body, array $keys ): ?array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The signature is in the text.
		$notice = json_decode( $body, true );
		$topic  = $keys['topic_arn'] ?? '';
		if ( ! is_array( $notice ) || '' === $topic || ( $notice['TopicArn'] ?? '' ) !== $topic || ! AmazonNotice::is_signed( $notice, fn( string $url ): string => $this->ask( 'GET', $url )['text'] ) ) {
			return null;
		}
		if ( 'SubscriptionConfirmation' === $notice['Type'] ) {
			$url = (string) $notice['SubscribeURL'];
			if ( AmazonNotice::is_amazon( $url ) ) {
				$this->ask( 'GET', $url );
			}
			return array();
		}
		$message   = json_decode( (string) $notice['Message'], true );
		$kind      = $message['notificationType'] ?? $message['eventType'] ?? '';
		$is_final  = 'Bounce' === $kind && 'Permanent' === ( $message['bounce']['bounceType'] ?? '' );
		$addresses = $is_final ? $message['bounce']['bouncedRecipients'] ?? array() : array();
		if ( 'Complaint' === $kind ) {
			$addresses = $message['complaint']['complainedRecipients'] ?? array();
		}
		return array_map(
			static fn( array $person ): array => array(
				'kind'    => $is_final ? 'bounce' : 'complaint',
				'address' => (string) ( $person['emailAddress'] ?? '' ),
			),
			array_values( $addresses )
		);
	}
}
