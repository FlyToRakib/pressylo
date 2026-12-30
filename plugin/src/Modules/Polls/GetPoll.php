<?php
/**
 * Action: show a poll.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With its result.
 */
final class GetPoll extends Action {

	/**
	 * What is needed.
	 *
	 * @param Polls $polls Their rules.
	 */
	public function __construct( private readonly Polls $polls ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'polls.get_poll',
			__( 'Show a poll', 'pressylo' ),
			__( 'Shows a poll with its answers and how often each was chosen.', 'pressylo' ),
			ActionEffect::Read,
			'manage_polls',
			InputFields::describe( array( 'poll_id' => InputFields::id() ) ),
			InputFields::describe( Polls::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return $this->polls->describe( $this->polls->find( $input['poll_id'] ) );
	}
}
