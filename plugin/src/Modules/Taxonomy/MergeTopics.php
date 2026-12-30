<?php
/**
 * Makes one topic out of several.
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
 * "Covid", "COVID-19" and "Corona" become one, with all articles.
 */
final class MergeTopics extends Action {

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
			'taxonomy.merge_topics',
			__( 'Merge topics', 'pressylo' ),
			__( 'Moves all articles of some topics to another topic, then deletes them.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_topics',
			InputFields::describe(
				array(
					'topic_ids'      => InputFields::ids( 20, 1 ),
					'replacement_id' => InputFields::id(),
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
		$replacement = Terms::find( Terms::TOPIC, $input['replacement_id'] );
		foreach ( array_unique( $input['topic_ids'] ) as $id ) {
			$this->removal->start( Terms::find( Terms::TOPIC, $id ), $replacement, $context );
		}
		return array( 'is_started' => true );
	}
}
