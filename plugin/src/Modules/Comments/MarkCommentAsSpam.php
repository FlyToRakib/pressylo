<?php
/**
 * Action: mark a comment as spam.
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
 * The spam plugin learns from it.
 */
final class MarkCommentAsSpam extends Action {

	/**
	 * What is needed.
	 *
	 * @param CommentRepository $comments Finds them.
	 * @param Comments          $rules    Their rules.
	 */
	public function __construct(
		private readonly CommentRepository $comments,
		private readonly Comments $rules,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'comments.mark_comment_as_spam',
			__( 'Mark a comment as spam', 'pressylo' ),
			__( 'Takes a comment off the website and tells the spam filter about it.', 'pressylo' ),
			ActionEffect::Write,
			'moderate_comments',
			InputFields::describe( array( 'comment_id' => InputFields::id() ) ),
			InputFields::describe( Comments::get_fields() ),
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
		$old = $this->comments->find( $input['comment_id'], $context->scope );
		$new = $this->rules->set_state( $old, 'spam' );
		$context->record_change( RecordChange::create( 'comment', $input['comment_id'], __( 'A comment', 'pressylo' ), array( 'state' => Comments::get_state( $old ) ), array( 'state' => Comments::get_state( $new ) ) ) );
		return Comments::describe( $new );
	}
}
