<?php
/**
 * Makes a topic.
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
 * Everybody who writes may do it, as in WordPress.
 */
final class CreateTopic extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.create_topic',
			__( 'Create a topic', 'pressylo' ),
			__( 'Makes a new topic.', 'pressylo' ),
			ActionEffect::Write,
			'create_articles',
			InputFields::describe( Terms::get_input_fields( false ), array( 'name' ) ),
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
		list( $term, $change ) = Terms::save( Terms::TOPIC, $input );
		$context->record_change( $change );
		$context->raise_event( 'topic_created', array( 'topic_id' => $term->term_id ) );
		return Terms::describe( $term );
	}
}
