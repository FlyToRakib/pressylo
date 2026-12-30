<?php
/**
 * Action: change a poll.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After the first vote only its end can be changed.
 */
final class UpdatePoll extends Action {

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
			'polls.update_poll',
			__( 'Change a poll', 'pressylo' ),
			__( 'Changes a poll. After the first vote only its end can be changed.', 'pressylo' ),
			ActionEffect::Write,
			'manage_polls',
			InputFields::describe(
				array(
					'poll_id' => InputFields::id(),
					'version' => InputFields::id(),
				) + Polls::get_input_fields(),
				array( 'poll_id', 'version', 'question', 'answers' )
			),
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
		$old = $this->polls->describe( $this->polls->find( $input['poll_id'] ) );
		$new = $this->polls->save( $old['id'], $input, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'poll', $new['id'], $new['question'], $old, $new ) );
		return $new;
	}
}
