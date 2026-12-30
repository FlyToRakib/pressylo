<?php
/**
 * Says something about an article to colleagues.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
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
 * Also as an answer. Who is mentioned gets a message.
 */
final class CreateEditorialComment extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles                   $articles Finds articles.
	 * @param EditorialCommentRepository $comments All comments.
	 * @param EditorialComments          $view     What the app gets.
	 * @param Policy                     $policy   Who belongs to the Newsroom.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly EditorialCommentRepository $comments,
		private readonly EditorialComments $view,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.create_editorial_comment',
			__( 'Write a comment for colleagues', 'pressylo' ),
			__( 'Adds an internal comment or an answer to an article, also about one paragraph. Readers never see it.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id'         => InputFields::id(),
					'body'               => InputFields::text( 5000, 1 ),
					'quote'              => InputFields::text( 500 ),
					'parent_id'          => InputFields::id( 0 ),
					'mentioned_user_ids' => InputFields::ids( 20 ),
				),
				array( 'article_id', 'body' )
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
	 * @throws ActionException When it is empty or answers nothing.
	 */
	public function run( array $input, ActionContext $context ): array {
		$article_id = $this->articles->find( $input['article_id'], $context->actor )[0]->ID;
		$body       = trim( sanitize_textarea_field( $input['body'] ) );
		if ( '' === $body ) {
			throw ActionException::invalid_input( array( 'body' => esc_html__( 'Please write something.', 'pressylo' ) ) );
		}
		$parent = $input['parent_id'] ? $this->comments->find( $input['parent_id'], AccessScope::everything() ) : null;
		if ( $input['parent_id'] && ( ! $parent || $parent['article_id'] !== $article_id || $parent['parent_id'] ) ) {
			throw ActionException::not_found();
		}
		$mentioned = array_values(
			array_filter(
				array_unique( $input['mentioned_user_ids'] ),
				fn( int $id ): bool => $this->policy->can( Actor::for_user( $id, Surface::System ), 'access_newsroom' )
			)
		);
		$id        = $this->comments->insert(
			array(
				'article_id'    => $article_id,
				'parent_id'     => $input['parent_id'],
				'quote'         => sanitize_textarea_field( $input['quote'] ),
				'body'          => $body,
				'mentioned_ids' => $mentioned,
				'resolved_by'   => 0,
			),
			$context->actor->user_id
		);
		$context->raise_event(
			'editorial_comment_created',
			array(
				'article_id'         => $article_id,
				'comment_id'         => $id,
				'parent_id'          => $input['parent_id'],
				'mentioned_user_ids' => $mentioned,
			)
		);
		return $this->view->list( $article_id );
	}
}
