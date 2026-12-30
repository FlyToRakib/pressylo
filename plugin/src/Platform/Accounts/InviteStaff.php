<?php
/**
 * Sends an invitation once more.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Jobs\JobRunner;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An older link stops working.
 */
final class InviteStaff extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts Rules for accounts.
	 * @param JobRunner     $jobs     Sends the email.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.invite_staff',
			__( 'Send an invitation', 'pressylo' ),
			__( 'Sends a link with which the person chooses a password.', 'pressylo' ),
			array( 'user_id' => InputFields::id() ),
			array( 'user_id' )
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
		$user = $this->accounts->find( $input['user_id'], $context->actor );
		$this->jobs->add(
			SendAccountEmailJob::KEY,
			array(
				'kind'    => SendAccountEmailJob::INVITATION,
				'user_id' => $user->ID,
			),
			$context->actor->user_id,
			JobRunner::PRIORITY_URGENT
		);
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return $this->accounts->describe( $user );
	}
}
