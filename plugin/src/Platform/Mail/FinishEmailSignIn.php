<?php
/**
 * Action: finish connecting a mailbox.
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
 * The person comes back from Google or Microsoft with a code.
 */
final class FinishEmailSignIn extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts $accounts The accounts.
	 */
	public function __construct( private readonly EmailAccounts $accounts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.finish_email_sign_in',
			__( 'Finish connecting a mailbox', 'pressylo' ),
			__( 'Takes the answer of the service after a person has signed in there.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'state' => InputFields::text( 200, 1 ),
					'code'  => InputFields::text( 4000, 1 ),
				)
			),
			InputFields::describe( array( 'label' => array( 'type' => 'string' ) ) ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the sign-in is not valid.
	 */
	public function run( array $input, ActionContext $context ): array {
		try {
			$provider = $this->accounts->finish_sign_in( $input['state'], $input['code'], $context->actor->user_id );
		} catch ( MailFailure $error ) {
			throw ActionException::invalid_input( array( 'code' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
		}
		$context->record_change( RecordChange::create( 'connected_account', 0, $provider->get_label(), array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		return array( 'label' => $provider->get_label() );
	}
}
