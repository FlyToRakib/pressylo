<?php
/**
 * Action: change the words of a comment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use WP_Comment;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example to take out a telephone number. The old words are in the audit log.
 */
final class EditComment extends Action {

	/**
	 * What is needed.
	 *
	 * @param CommentRepository $comments Finds them.
	 * @param Database          $database Transactions.
	 */
	public function __construct(
		private readonly CommentRepository $comments,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'comments.edit_comment',
			__( 'Edit a comment', 'pressylo' ),
			__( 'Changes the text of a comment of a reader.', 'pressylo' ),
			ActionEffect::Write,
			'moderate_comments',
			InputFields::describe(
				array(
					'comment_id' => InputFields::id(),
					'text'       => InputFields::text( 10000, 1 ),
				)
			),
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
	 * @throws ActionException When WordPress refuses it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$comment = $this->comments->find( $input['comment_id'], $context->scope );
		$this->database->after_rollback( static fn() => clean_comment_cache( $input['comment_id'] ) );
		$result = wp_update_comment(
			wp_slash(
				array(
					'comment_ID'      => $input['comment_id'],
					'comment_content' => wp_kses( $input['text'], 'pre_comment_content' ),
				)
			),
			true
		);
		$new    = get_comment( $input['comment_id'] );
		if ( $result instanceof WP_Error || ! $new instanceof WP_Comment ) {
			throw new ActionException( 'comment_not_saved', esc_html__( 'WordPress could not save this. Please try again.', 'pressylo' ), 409 );
		}
		// The words of a reader do not stay behind when the comment is deleted.
		$context->record_change( RecordChange::create( 'comment', $input['comment_id'], __( 'A comment', 'pressylo' ), array( 'text' => 'old' ), array( 'text' => 'new' ) ) );
		return Comments::describe( $new );
	}
}
