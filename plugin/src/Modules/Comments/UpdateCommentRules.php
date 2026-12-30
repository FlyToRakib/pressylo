<?php
/**
 * Action: change the rules for comments.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saved in the discussion settings of WordPress.
 */
final class UpdateCommentRules extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'comments.update_comment_rules',
			__( 'Change the rules for comments', 'pressylo' ),
			__( 'Changes who may comment, what waits for approval, and which words are blocked.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( CommentRules::get_fields() ),
			InputFields::describe( CommentRules::get_fields() ),
			AuditGroup::Administration,
			is_interactive_only: true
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
		$before = CommentRules::read();
		CommentRules::save( $input );
		$after = CommentRules::read();
		$context->record_change( RecordChange::create( 'settings', 0, __( 'Comments', 'pressylo' ), $before, $after ) );
		return $after;
	}
}
