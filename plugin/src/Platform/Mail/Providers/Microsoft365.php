<?php
/**
 * Emails through a mailbox at Microsoft.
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
final class Microsoft365 extends EmailSignIn {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'microsoft_365';
	}

	/**
	 * Name of the service.
	 */
	public function get_label(): string {
		return 'Microsoft 365';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool, is_optional?: bool}>
	 */
	public function get_fields(): array {
		$fields = parent::get_fields();
		$fields['client_id']['help'] = __( 'From Microsoft Entra: register an app with the platform "Web" and the delegated right Mail.Send.', 'pressylo' );
		$fields['client_secret']['help'] = __( 'Microsoft advises against newsletters through a mailbox. It is right for the emails of the newsroom.', 'pressylo' );
		$fields['tenant'] = array(
			'label'       => __( 'Directory (tenant) ID', 'pressylo' ),
			'help'        => __( 'Empty for an app that is open to all organizations.', 'pressylo' ),
			'is_secret'   => false,
			'is_optional' => true,
		);
		return $fields;
	}

	/**
	 * Address of the organization.
	 *
	 * @param array<string, string> $keys What the person entered.
	 * @param string                $end  "authorize" or "token".
	 */
	private static function get_address( array $keys, string $end ): string {
		$tenant = $keys['tenant'] ?? '';
		return 'https://login.microsoftonline.com/' . ( '' === $tenant ? 'organizations' : rawurlencode( $tenant ) ) . "/oauth2/v2.0/{$end}";
	}

	/**
	 * Address where a person signs in.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	protected function get_sign_in_address( array $keys ): string {
		return self::get_address( $keys, 'authorize' );
	}

	/**
	 * Address that gives out keys.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	protected function get_key_address( array $keys ): string {
		return self::get_address( $keys, 'token' );
	}

	/**
	 * Only to send.
	 */
	protected function get_rights(): string {
		return 'offline_access https://graph.microsoft.com/Mail.Send';
	}

	/**
	 * Sends one email.
	 *
	 * @param OutgoingEmail         $email What.
	 * @param array<string, string> $keys  By name of the field.
	 * @throws MailFailure When it was not taken.
	 */
	public function send( OutgoingEmail $email, array $keys ): void {
		$answer = $this->ask(
			'POST',
			'https://graph.microsoft.com/v1.0/me/sendMail',
			array(
				'Authorization' => "Bearer {$keys['access_token']}",
				'Content-Type'  => 'text/plain',
			),
			base64_encode( MimeWriter::write( $email ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Microsoft wants emails in this form.
			true
		);
		if ( 202 !== $answer['status'] ) {
			throw $this->refuse( $answer['status'], $answer['body']['error']['message'] ?? '', is_key_wrong: 401 === $answer['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
	}

}
