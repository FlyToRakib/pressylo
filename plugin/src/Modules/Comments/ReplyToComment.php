<?php
/**
 * Action: answer a reader in public.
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
use WP_Comment;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the name of the person who is signed in. A waiting comment is approved with it.
 */
final class ReplyToComment extends Action {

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
			'comments.reply_to_comment',
			__( 'Answer a comment', 'pressylo' ),
			__( 'Writes a public answer below a comment of a reader.', 'pressylo' ),
			ActionEffect::Write,
			'moderate_comments',
			InputFields::describe(
				array(
					'comment_id' => InputFields::id(),
					'text'       => InputFields::text( 10000, 1 ),
				)
			),
			InputFields::describe( Comments::get_fields() ),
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
	 * @throws ActionException When WordPress refuses it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$comment = $this->comments->find( $input['comment_id'], $context->scope );
		$user    = get_userdata( $context->actor->user_id );
		if ( ! $user ) {
			throw ActionException::permission_denied();
		}
		$this->rules->set_state( $comment, 'approved' );
		$id     = wp_new_comment(
			wp_slash(
				array(
					'comment_post_ID'      => (int) $comment->comment_post_ID,
					'comment_parent'       => (int) $comment->comment_ID,
					'comment_content'      => wp_kses( $input['text'], 'pre_comment_content' ),
					'comment_type'         => 'comment',
					'user_id'              => $user->ID,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_author_url'   => '',
					'comment_author_IP'    => $context->actor->address,
				)
			),
			true
		);
		$answer = is_int( $id ) ? get_comment( $id ) : null;
		if ( ! $answer instanceof WP_Comment ) {
			throw new ActionException( 'comment_not_saved', $id instanceof WP_Error ? esc_html( wp_strip_all_tags( $id->get_error_message() ) ) : esc_html__( 'WordPress could not save this. Please try again.', 'pressylo' ), 409 );
		}
		$answer = $this->rules->set_state( $answer, 'approved' );
		$context->record_change( RecordChange::create( 'comment', (int) $answer->comment_ID, $user->display_name, array(), array( 'text' => $answer->comment_content ) ) );
		return Comments::describe( $answer );
	}
}
