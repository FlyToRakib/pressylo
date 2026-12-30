<?php
/**
 * Emails through a mailbox at Google.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail\Providers;

use Pressylo\Extension\EmailSignIn;
use Pressylo\Platform\Mail\MailFailure;
use Pressylo\Platform\Mail\MimeWriter;
use Pressylo\Platform\Mail\OutgoingEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returned emails come back into the mailbox.
 */
final class GoogleWorkspace extends EmailSignIn {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'google_workspace';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Google Workspace';
	}

	/**
	 * What a person enters.
	 *
	 * @return array{client_id: array{label: string, help: string, is_secret: bool}, client_secret: array{label: string, help: string, is_secret: bool}}
	 */
	public function get_fields(): array {
		$fields                          = parent::get_fields();
		$fields['client_id']['help']     = __( 'From the Google Cloud console: switch the Gmail API on, choose the audience "Internal", and make an OAuth client of the type "Web application".', 'pressylo' );
		$fields['client_secret']['help'] = __( 'Google allows about 2,000 emails a day, so it is not made for newsletters.', 'pressylo' );
		return $fields;
	}

	/**
	 * Address where a person signs in.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	protected function get_sign_in_address( array $keys ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The same for everybody.
		return 'https://accounts.google.com/o/oauth2/v2/auth';
	}

	/**
	 * Address that gives out keys.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	protected function get_key_address( array $keys ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The same for everybody.
		return 'https://oauth2.googleapis.com/token';
	}

	/**
	 * Only to send.
	 */
	protected function get_rights(): string {
		return 'https://www.googleapis.com/auth/gmail.send';
	}

	/**
	 * Otherwise the key ends after an hour.
	 *
	 * @return array<string, string>
	 */
	protected function get_sign_in_values(): array {
		return array(
			'access_type' => 'offline',
			'prompt'      => 'consent',
		);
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
			'url'     => 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send',
			'headers' => array( 'Authorization' => "Bearer {$keys['access_token']}" ),
			'body'    => array( 'raw' => rtrim( strtr( base64_encode( MimeWriter::write( $email ) ), '+/', '-_' ), '=' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Google wants emails in this form.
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
			$reason = (string) ( $answer['body']['error']['errors'][0]['reason'] ?? '' );
			return $this->refuse( $answer['status'], $answer['body']['error']['message'] ?? '', is_quota_over: str_contains( $reason, 'imitExceeded' ), is_key_wrong: 401 === $answer['status'] );
		}
		return null;
	}

}
