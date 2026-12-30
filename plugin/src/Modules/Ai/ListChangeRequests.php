<?php
/**
 * Lists changes that AI has prepared.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody sees only their own.
 */
final class ListChangeRequests extends Action {

	/**
	 * What is needed.
	 *
	 * @param ChangeRequestRepository $requests What waits.
	 * @param ChangeRequests          $changes  Describes and carries out changes.
	 */
	public function __construct(
		private readonly ChangeRequestRepository $requests,
		private readonly ChangeRequests $changes,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.list_change_requests',
			__( 'List changes of AI', 'pressylo' ),
			__( 'Changes that wait for you, and the last ones you have decided about.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array() ),
			InputFields::describe( array( 'items' => InputFields::describe_list( ChangeRequests::get_fields() ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- There is nothing to choose.
		return array( 'items' => array_map( $this->changes->describe( ... ), $this->requests->find_all_for( $context->actor->user_id ) ) );
	}
}
