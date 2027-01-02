<?php
/**
 * Action: shows one member of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the account of one person.
 */
final class GetStaffAccount extends Action {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts All accounts.
	 * @param Policy        $policy   Who may change whom.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'accounts.get_staff_account',
			__( 'Show a person', 'pressylo' ),
			__( 'Shows the account of one member of the staff with the roles.', 'pressylo' ),
			ActionEffect::Read,
			'manage_people',
			InputFields::describe( array( 'user_id' => InputFields::id() ) ),
			InputFields::describe( array( 'can_be_changed' => array( 'type' => 'boolean' ) ) + StaffAccounts::get_schema()['properties'] ),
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
		$user = $this->accounts->read( $input['user_id'] );
		return array( 'can_be_changed' => $this->policy->can_manage_account( $context->actor, $user ) ) + $this->accounts->describe( $user );
	}
}
