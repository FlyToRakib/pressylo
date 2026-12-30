<?php
/**
 * Action: publish a poll.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From now on readers can vote.
 */
final class PublishPoll extends Action {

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
			'polls.publish_poll',
			__( 'Publish a poll', 'pressylo' ),
			__( 'Shows a poll to readers, so that they can vote.', 'pressylo' ),
			ActionEffect::Write,
			'manage_polls',
			InputFields::describe(
				array(
					'poll_id' => InputFields::id(),
					'version' => InputFields::id(),
				)
			),
			InputFields::describe( Polls::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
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
	public function run( array $input, ActionContext $context ): array {
		return $this->polls->change_status( $this->polls->find( $input['poll_id'] ), $input['version'], 'published', $context );
	}
}
