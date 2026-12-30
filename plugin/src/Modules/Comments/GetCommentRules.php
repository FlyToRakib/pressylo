<?php
/**
 * Action: show the rules for comments.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are the discussion settings of WordPress.
 */
final class GetCommentRules extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'comments.get_comment_rules',
			__( 'Show the rules for comments', 'pressylo' ),
			__( 'Tells who may comment, what waits for approval, and which words are blocked.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( CommentRules::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		return CommentRules::read();
	}
}
