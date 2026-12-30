<?php
/**
 * Tells what AI can do now.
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
 * For the buttons of the Newsroom.
 */
final class GetAiState extends Action {

	/**
	 * Letters that all steps of an article send and get, about.
	 */
	private const ARTICLE_INPUT  = 60_000;
	private const ARTICLE_OUTPUT = 15_000;

	/**
	 * What is needed.
	 *
	 * @param AiAccount  $account  The service.
	 * @param AiCalls    $calls    What is on.
	 * @param AiSettings $settings Decisions of the owner.
	 */
	public function __construct(
		private readonly AiAccount $account,
		private readonly AiCalls $calls,
		private readonly AiSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.get_ai_state',
			__( 'See what AI can do', 'pressylo' ),
			__( 'Which tasks AI may do now.', 'pressylo' ),
			ActionEffect::Read,
			'use_ai',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'is_connected'   => InputFields::flag(),
					'tasks'          => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'can_search_web' => InputFields::flag(),
					'can_transcribe' => InputFields::flag(),
					'can_use_tools'  => InputFields::flag(),
					// US dollars for an article of 500 words. Null when nobody knows.
					'article_cost'   => array( 'type' => array( 'number', 'null' ) ),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody.
		$provider = ( $this->account->get() ?? array( null ) )[0];
		$cost     = $this->calls->estimate( AiTask::WholeArticle, self::ARTICLE_INPUT, self::ARTICLE_OUTPUT );
		return array(
			'is_connected'   => null !== $provider,
			'tasks'          => array_values( array_map( static fn( AiTask $task ): string => $task->value, array_filter( AiTask::cases(), fn( AiTask $task ): bool => $this->calls->is_on( $task ) ) ) ),
			'can_search_web' => $provider?->can_search_web() && $this->settings->read( 'searches_web' ),
			'can_transcribe' => (bool) $provider?->can_transcribe(),
			'can_use_tools'  => (bool) $provider?->can_use_tools(),
			'article_cost'   => null === $cost ? null : round( $cost / 1_000_000, 2 ),
		);
	}
}
