<?php
/**
 * Action: finish the sign-in at a social network.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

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
 * Only for the person who has begun it, and only for some minutes.
 */
final class FinishAccountSignIn extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialAccounts $accounts The accounts.
	 */
	public function __construct( private readonly SocialAccounts $accounts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.finish_account_sign_in',
			__( 'Finish connecting an account', 'pressylo' ),
			__( 'Takes the answer of the network after a person has signed in there.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'state' => InputFields::text( 200, 1 ),
					'code'  => InputFields::text( 2000, 1 ),
				)
			),
			InputFields::describe( SocialAccounts::get_fields() ),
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
			$account = $this->accounts->finish_sign_in( $input['state'], $input['code'], $context->actor->user_id );
		} catch ( SocialException $error ) {
			throw ActionException::invalid_input( array( 'code' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
		}
		$context->record_change( RecordChange::create( 'connected_account', $account['id'], $account['name'], array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		return $this->accounts->describe( $account );
	}
}
