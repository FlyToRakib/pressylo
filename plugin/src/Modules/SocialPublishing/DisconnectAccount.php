<?php
/**
 * Action: disconnect an account.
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
 * Posts stay in the network. Our list of them goes.
 */
final class DisconnectAccount extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialAccounts       $accounts The accounts.
	 * @param SocialPostRepository $posts    Their posts.
	 */
	public function __construct(
		private readonly SocialAccounts $accounts,
		private readonly SocialPostRepository $posts,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.disconnect_account',
			__( 'Disconnect an account', 'pressylo' ),
			__( 'Forgets the keys of an account and its list of posts. Nothing is posted there any more.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_settings',
			InputFields::describe( array( 'account_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_disconnected' => InputFields::flag() ) ),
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
	 * @throws ActionException When it is not connected.
	 */
	public function run( array $input, ActionContext $context ): array {
		$account = $this->accounts->find( $input['account_id'] );
		$this->accounts->disconnect( $account );
		$this->posts->forget_all( 'account_id', $account['id'] );
		$context->record_change( RecordChange::create( 'connected_account', $account['id'], $account['name'], array( 'is_connected' => true ), array( 'is_connected' => false ) ) );
		return array( 'is_disconnected' => true );
	}
}
