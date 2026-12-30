<?php
/**
 * Shows all accounts of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\Action;;
use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\InputFields;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fifty on a page. Readers are not in it.
 */
final class ListStaffAccounts extends Action {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts All accounts.
	 */
	public function __construct( private readonly StaffAccounts $accounts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'accounts.list_staff_accounts',
			__( 'Show people', 'pressylo' ),
			__( 'Lists the accounts of the staff with their roles.', 'pressylo' ),
			ActionEffect::Read,
			'manage_people',
			InputFields::describe(
				array(
					'search' => InputFields::text( 100 ),
					'role'   => InputFields::text( 60 ),
					'status' => array(
						'type'    => 'string',
						'enum'    => array( '', ...array_column( AccountStatus::cases(), 'value' ) ),
						'default' => '',
					),
					'page'   => InputFields::id() + array(
						'maximum' => 10000,
						'default' => 1,
					),
				),
				array()
			),
			InputFields::describe(
				array(
					'items' => array(
						'type'  => 'array',
						'items' => StaffAccounts::get_schema(),
					),
					'total' => array( 'type' => 'integer' ),
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Not needed.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->accounts->list( trim( $input['search'] ), $input['role'], $input['status'], $input['page'] );
	}
}
