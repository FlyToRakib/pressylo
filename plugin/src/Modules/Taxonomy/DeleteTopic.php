<?php
/**
 * Deletes a topic.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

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
 * The articles stay, only without this topic.
 */
final class DeleteTopic extends Action {

	/**
	 * What is needed.
	 *
	 * @param TermRemoval $removal Moves the articles.
	 */
	public function __construct( private readonly TermRemoval $removal ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.delete_topic',
			__( 'Delete a topic', 'pressylo' ),
			__( 'Deletes a topic. Its articles stay.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_topics',
			InputFields::describe(
				array(
					'topic_id' => InputFields::id(),
				)
			),
			InputFields::describe( array( 'is_started' => array( 'type' => 'boolean' ) ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->removal->start( Terms::find( Terms::TOPIC, $input['topic_id'] ), null, $context );
		return array( 'is_started' => true );
	}
}
