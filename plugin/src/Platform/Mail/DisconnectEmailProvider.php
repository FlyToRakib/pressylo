<?php
/**
 * Action: disconnect an email service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What it was for goes back to the website.
 */
final class DisconnectEmailProvider extends Action {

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
			'platform.disconnect_email_provider',
			__( 'Disconnect an email service', 'pressylo' ),
			__( 'Forgets the keys of a service. The website itself sends the emails again.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_settings',
			InputFields::describe( array( 'provider' => InputFields::text( 40, 1 ) ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$provider = $this->providers->get( $input['provider'] );
		$this->accounts->disconnect( $provider );
		$context->record_change( RecordChange::create( 'connected_account', 0, $provider->get_label(), array( 'is_connected' => true ), array( 'is_connected' => false ) ) );
		return array( 'is_done' => true );
	}
}
