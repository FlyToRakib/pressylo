<?php
/**
 * Gives the open work of one person to another.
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
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For somebody who leaves or is away for long. What is published stays as it
 * is, and so do all names above articles.
 */
final class HandOverWork extends Action {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts Rules for accounts.
	 * @param Policy        $policy   Who may work here.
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
			'accounts.hand_over_work',
			__( 'Hand over open work', 'pressylo' ),
			__( 'Gives articles that are not published, open assignments and news tips of one person to another.', 'pressylo' ),
			ActionEffect::Write,
			'manage_people',
			InputFields::describe(
				array(
					'user_id'     => InputFields::id(),
					'new_user_id' => InputFields::id(),
				)
			),
			InputFields::describe( array( 'count' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array{count: int}
	 * @throws ActionException When the other person cannot take it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->accounts->find( $input['user_id'], $context->actor );
		$new = get_userdata( $input['new_user_id'] );
		if ( ! $new || $new->ID === $old->ID || ! $this->policy->is_staff( $new ) || ! $this->policy->may_enter( $new ) ) {
			throw ActionException::invalid_input( array( 'new_user_id' => esc_html__( 'Please choose another person who works here.', 'pressylo' ) ) );
		}
		/**
		 * Gives the open work of one person to another. Each part of the
		 * Newsroom adds how many things it has given.
		 *
		 * @since 1.0.0
		 *
		 * @param int $count       Things so far.
		 * @param int $user_id     Who had them.
		 * @param int $new_user_id Who gets them.
		 */
		$count = (int) apply_filters( 'pressylo_hand_over_work', 0, $old->ID, $new->ID );
		if ( $count > 0 ) {
			$context->record_change( RecordChange::create( 'user', $old->ID, $old->display_name, array(), array( 'open_work_given_to' => $new->display_name ) ) );
			$context->raise_event(
				'work_handed_over',
				array(
					'user_id'     => $old->ID,
					'new_user_id' => $new->ID,
					'count'       => $count,
				)
			);
		}
		return array( 'count' => $count );
	}
}
