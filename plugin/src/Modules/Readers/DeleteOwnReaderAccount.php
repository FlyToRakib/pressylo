<?php
/**
 * Action: delete the own account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\StepUp;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for readers. People of the staff are suspended by an administrator, because their articles stay.
 */
final class DeleteOwnReaderAccount extends Action {

	/**
	 * What is needed.
	 *
	 * @param StepUp  $step_up Asks for the password.
	 * @param Readers $readers Their rules.
	 */
	public function __construct(
		private readonly StepUp $step_up,
		private readonly Readers $readers,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.delete_own_reader_account',
			__( 'Delete my account', 'pressylo' ),
			__( 'Closes the own account at once and removes all that is stored about it.', 'pressylo' ),
			ActionEffect::Destructive,
			'',
			InputFields::describe( array( 'password' => InputFields::text( 4096, 1 ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			calls_per_minute: 5,
			saves_itself: true,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the password is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = $this->readers->find( $context->actor->user_id );
		try {
			$this->step_up->confirm( $user->ID, 'password', $input['password'] );
		} catch ( ActionException $error ) {
			throw 'wrong_password' === $error->error_code ? ActionException::invalid_input( array( 'password' => esc_html( $error->getMessage() ) ) ) : $error;
		}
		$context->record_change( RecordChange::create( 'user', $user->ID, __( 'A reader', 'pressylo' ), array( 'status' => 'active' ), array( 'status' => 'deleted' ) ) );
		$this->readers->start_deletion( $user );
		return array( 'is_done' => true );
	}
}
