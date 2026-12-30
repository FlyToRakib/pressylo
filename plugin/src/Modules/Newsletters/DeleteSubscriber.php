<?php
/**
 * Action: delete a subscriber.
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
 * Everything about the person goes.
 */
final class DeleteSubscriber extends Action {

	/**
	 * What is needed.
	 *
	 * @param SubscriberRepository $people All of them.
	 */
	public function __construct( private readonly SubscriberRepository $people ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.delete_subscriber',
			__( 'Delete a subscriber', 'pressylo' ),
			__( 'Deletes a person from all newsletters for ever.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_newsletters',
			InputFields::describe( array( 'subscriber_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			needs_confirmation: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the person does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$person = $this->people->find( $input['subscriber_id'] );
		if ( ! $person ) {
			throw ActionException::not_found();
		}
		$this->people->forget( $person['id'] );
		$context->record_change( RecordChange::create( 'subscriber', $person['id'], __( 'A subscriber', 'pressylo' ), array( 'status' => $person['status'] ), array() ) );
		return array( 'is_done' => true );
	}
}
