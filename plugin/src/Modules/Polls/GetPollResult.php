<?php
/**
 * Action: show the result to readers.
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
 * For pages that come from a cache.
 */
final class GetPollResult extends Action {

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
			'polls.get_poll_result',
			__( 'Show the result of a poll', 'pressylo' ),
			__( 'Shows the result of a poll that readers can see.', 'pressylo' ),
			ActionEffect::Read,
			'',
			InputFields::describe( array( 'poll_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'is_open'    => InputFields::flag(),
					'vote_count' => array( 'type' => 'integer' ),
					'options'    => Polls::get_option_schema(),
				)
			),
			is_public: true,
			calls_per_minute: 60
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When readers cannot see it.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody.
		return array_intersect_key( $this->polls->find_public( $input['poll_id'] ) ?? throw ActionException::not_found(), array_flip( array( 'is_open', 'vote_count', 'options' ) ) );
	}
}
