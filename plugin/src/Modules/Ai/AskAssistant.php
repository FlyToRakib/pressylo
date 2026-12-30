<?php
/**
 * Asks the assistant.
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
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It sees what the person may see. Changes wait until the person says yes.
 */
final class AskAssistant extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assistant               $assistant Answers.
	 * @param ChangeRequestRepository $requests  Prepared changes.
	 * @param ChangeRequests          $changes   Describes them.
	 */
	public function __construct(
		private readonly Assistant $assistant,
		private readonly ChangeRequestRepository $requests,
		private readonly ChangeRequests $changes,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.ask_assistant',
			__( 'Ask the assistant', 'pressylo' ),
			__( 'Answers a question about articles, plans and numbers, and prepares changes.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe(
				array(
					'question' => InputFields::text( 4000, 1 ),
					'turns'    => array(
						'type'     => 'array',
						'maxItems' => 30,
						'items'    => InputFields::describe(
							array(
								'role' => InputFields::choice( array( 'user', 'assistant' ) ),
								'text' => InputFields::text( 8000, 1 ),
							)
						),
						'default'  => array(),
					),
				),
				array( 'question' )
			),
			InputFields::describe(
				array(
					'text'    => array( 'type' => 'string' ),
					'changes' => InputFields::describe_list( ChangeRequests::get_fields() ),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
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
		$user_id = $context->actor->user_id;
		$answer  = $this->assistant->answer( $input['question'], $input['turns'], $user_id );
		$rows    = array_filter( array_map( fn( int $id ): ?array => $this->requests->find_own( $id, $user_id ), $answer['change_ids'] ) );
		return array(
			'text'    => $answer['text'],
			'changes' => array_values( array_map( $this->changes->describe( ... ), $rows ) ),
		);
	}
}
