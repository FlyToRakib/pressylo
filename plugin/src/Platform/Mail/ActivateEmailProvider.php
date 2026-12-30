<?php
/**
 * Action: choose what an email service is for.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only after a test email, so a wrong key never stops all emails.
 */
final class ActivateEmailProvider extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts  $accounts  The accounts.
	 * @param EmailProviders $providers All services.
	 */
	public function __construct(
		private readonly EmailAccounts $accounts,
		private readonly EmailProviders $providers,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.activate_email_provider',
			__( 'Choose what sends emails', 'pressylo' ),
			__( 'Chooses what sends normal emails, what stands in when that fails, and what sends newsletters. A service needs a test email first.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'role'     => InputFields::choice( EmailAccounts::ROLES ),
					'provider' => InputFields::text( 40 ),
				)
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was not tested.
	 */
	public function run( array $input, ActionContext $context ): array {
		$key = $input['provider'];
		if ( '' !== $key && EmailAccounts::WEBSITE !== $key && ! $this->accounts->is_tested( $this->providers->get( $key )->get_key() ) ) {
			throw new ActionException( 'email_not_tested', esc_html__( 'First send a test email through this service.', 'pressylo' ), 409 );
		}
		$old = $this->accounts->get_way( $input['role'] );
		$this->accounts->set_way( $input['role'], $key );
		$context->record_change( RecordChange::create( 'email', 0, __( 'Email', 'pressylo' ), array( $input['role'] => $old ), array( $input['role'] => $this->accounts->get_way( $input['role'] ) ) ) );
		return array( 'is_done' => true );
	}
}
