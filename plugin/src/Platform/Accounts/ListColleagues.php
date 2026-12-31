<?php
/**
 * Finds people of the newsroom by name.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only names. For mentions and assignments.
 */
final class ListColleagues extends Action {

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
			'accounts.list_colleagues',
			__( 'Find colleagues', 'pressylo' ),
			__( 'Finds people of the newsroom by their name.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'search'  => InputFields::text( 100 ),
					'user_id' => InputFields::id( 0 ),
				),
				array()
			),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'id'   => array( 'type' => 'integer' ),
							'name' => array( 'type' => 'string' ),
						)
					),
				)
			),
			is_for_colleagues: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody in the Newsroom gets the same.
		// Articles of somebody who has left can still be looked for.
		$status = $input['user_id'] ? '' : AccountStatus::Active->value;
		$page   = $this->accounts->list( trim( $input['search'] ), '', $status, 1, $input['user_id'] );
		return array(
			'items' => array_map(
				static fn( array $account ): array => array(
					'id'   => $account['id'],
					'name' => $account['display_name'],
				),
				$page['items']
			),
		);
	}
}
