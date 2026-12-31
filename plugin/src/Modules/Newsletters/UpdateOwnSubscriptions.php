<?php
/**
 * Action: choose the own newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * For readers with an account. Their address is confirmed already.
 */
final class UpdateOwnSubscriptions extends Action {

	/**
	 * What is needed.
	 *
	 * @param Subscribers $subscribers Their rules.
	 */
	public function __construct( private readonly Subscribers $subscribers ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.update_own_subscriptions',
			__( 'Choose my newsletters', 'pressylo' ),
			__( 'A reader with an account chooses all newsletters at once.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'newsletter_ids' => InputFields::ids( 30 ) ), array() ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When nobody is signed in.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = get_userdata( $context->actor->user_id );
		if ( ! $user ) {
			throw ActionException::permission_denied();
		}
		$this->subscribers->choose( $user, $input['newsletter_ids'] );
		$context->record_change( RecordChange::create( 'user', $user->ID, __( 'A reader', 'pressylo' ), array(), array( 'newsletter_count' => count( $input['newsletter_ids'] ) ) ) );
		return array( 'is_done' => true );
	}
}
