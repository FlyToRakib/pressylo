<?php
/**
 * Action: unblock a reader.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The password stays as it was.
 */
final class ReactivateReader extends Action {

	/**
	 * What is needed.
	 *
	 * @param Readers          $readers  Their rules.
	 * @param ReaderRepository $table    All of them.
	 * @param Database         $database Transactions.
	 */
	public function __construct(
		private readonly Readers $readers,
		private readonly ReaderRepository $table,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.reactivate_reader',
			__( 'Unblock a reader', 'pressylo' ),
			__( 'The reader can sign in again.', 'pressylo' ),
			ActionEffect::Write,
			'manage_readers',
			InputFields::describe( array( 'user_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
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
		$user = $this->readers->find( $input['user_id'] );
		if ( $this->table->set_status( $user->ID, ReaderRepository::ACTIVE, ReaderRepository::SUSPENDED ) ) {
			$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
			AccountStatus::Active->save( $user->ID );
			$context->record_change( RecordChange::create( 'user', $user->ID, __( 'A reader', 'pressylo' ), array( 'status' => ReaderRepository::SUSPENDED ), array( 'status' => ReaderRepository::ACTIVE ) ) );
		}
		return array( 'is_done' => true );
	}
}
