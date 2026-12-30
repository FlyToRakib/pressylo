<?php
/**
 * Changes a topic.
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
 * What is not sent stays as it is.
 */
final class UpdateTopic extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.update_topic',
			__( 'Change a topic', 'pressylo' ),
			__( 'Changes name, address or description of a topic.', 'pressylo' ),
			ActionEffect::Write,
			'manage_topics',
			InputFields::describe( array( 'topic_id' => InputFields::id() ) + Terms::get_input_fields( false ), array( 'topic_id' ) ),
			InputFields::describe( Terms::get_fields() ),
			AuditGroup::Editorial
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
		list( $term, $change ) = Terms::save( Terms::TOPIC, $input, Terms::find( Terms::TOPIC, $input['topic_id'] ) );
		if ( $change->changes ) {
			$context->record_change( $change );
			$context->raise_event( 'topic_updated', array( 'topic_id' => $term->term_id ) );
		}
		return Terms::describe( $term );
	}
}
