<?php
/**
 * Sends a test email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes to the address of the person themself, so nobody can use it to write
 * to strangers.
 */
final class SendTestEmail extends Action {

	/**
	 * What is needed.
	 *
	 * @param Mailer        $mailer   Sends.
	 * @param EmailSettings $settings Knows whether a mail server waits for its test.
	 */
	public function __construct(
		private readonly Mailer $mailer,
		private readonly EmailSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.send_test_email',
			__( 'Send a test email', 'pressylo' ),
			__( 'Sends a short email to your own address with the saved settings, or through one connected service.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array( 'provider' => InputFields::text( 40 ) ), array() ),
			InputFields::describe( array( 'recipient' => array( 'type' => 'string' ) ) ),
			AuditGroup::Administration,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   The service, or empty.
	 * @param ActionContext        $context Who is asking.
	 * @return array{recipient: string}
	 * @throws ActionException When it could not be sent.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = get_userdata( $context->actor->user_id );
		if ( ! $user instanceof WP_User ) {
			throw ActionException::permission_denied();
		}
		$message = new EmailMessage(
			$user->user_email,
			'test_email',
			determine_locale(),
			__( 'Test email', 'pressylo' ),
			array(
				__( 'This is a test. If you can read it, sending emails works.', 'pressylo' ),
				__( 'Please also look into which folder it arrived. If it is in "Spam", check the domain in the email settings.', 'pressylo' ),
			),
			is_requested: true,
			user_id: $user->ID
		);
		if ( '' === $input['provider'] && $this->settings->needs_server_test() ) {
			$this->settings->try_server( fn() => $this->mailer->send_now( $message, EmailAccounts::WEBSITE ) );
		} else {
			$this->mailer->send_now( $message, $input['provider'] );
		}
		$context->record_change( RecordChange::viewed( 'email', 0, __( 'Test email', 'pressylo' ) ) );
		return array( 'recipient' => $user->user_email );
	}
}
