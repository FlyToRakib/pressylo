<?php
/**
 * Action: make a poll.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Modules\Readers\Readers;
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
 * Readers see it only after it was published.
 */
final class CreatePoll extends Action {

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
			'polls.create_poll',
			__( 'Create a poll', 'pressylo' ),
			__( 'Makes a poll with one question and two to ten answers. Readers do not see it yet.', 'pressylo' ),
			ActionEffect::Write,
			'manage_polls',
			InputFields::describe( Polls::get_input_fields(), array( 'question', 'answers' ) ),
			InputFields::describe( Polls::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$poll = $this->polls->save( 0, $input, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'poll', $poll['id'], $poll['question'], array(), $poll ) );
		return $poll;
	}
}
