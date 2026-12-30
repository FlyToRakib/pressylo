<?php
/**
 * Ends a talk about an article, or opens it again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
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
 * It stays and can be read.
 */
final class ResolveEditorialComment extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles                   $articles Finds articles.
	 * @param EditorialCommentRepository $comments All comments.
	 * @param EditorialComments          $list     What the app gets.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly EditorialCommentRepository $comments,
		private readonly EditorialComments $list,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.resolve_editorial_comment',
			__( 'Mark a comment as done', 'pressylo' ),
			__( 'Says that an internal comment is settled, or opens it again.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'comment_id'  => InputFields::id(),
					'version'     => InputFields::id(),
					'is_resolved' => array( 'type' => 'boolean' ),
				)
			),
			EditorialComments::get_schema(),
			AuditGroup::Editorial,
			is_audited: false
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function run( array $input, ActionContext $context ): array {
		$comment = $this->comments->find( $input['comment_id'], AccessScope::everything() );
		if ( ! $comment || $comment['parent_id'] ) {
			throw ActionException::not_found();
		}
		$this->articles->find( $comment['article_id'], $context->actor );
		$changes = array(
			'resolved_at' => $input['is_resolved'] ? gmdate( 'Y-m-d H:i:s' ) : null,
			'resolved_by' => $input['is_resolved'] ? $context->actor->user_id : 0,
		);
		$this->comments->update( $comment['id'], $changes, $input['version'] );
		return $this->list->list( $comment['article_id'] );
	}
}
