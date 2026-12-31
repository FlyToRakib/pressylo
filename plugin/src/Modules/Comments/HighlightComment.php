<?php
/**
 * Action: show a comment as chosen by the editors.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A good comment gets a mark on the website.
 */
final class HighlightComment extends Action {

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
			'comments.highlight_comment',
			__( 'Highlight a comment', 'pressylo' ),
			__( 'Marks a public comment as chosen by the editors, or takes the mark away.', 'pressylo' ),
			ActionEffect::Write,
			'moderate_comments',
			InputFields::describe(
				array(
					'comment_id'     => InputFields::id(),
					'is_highlighted' => array( 'type' => 'boolean' ),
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
	 * @throws ActionException When it is not public.
	 */
	public function run( array $input, ActionContext $context ): array {
		$comment = $this->comments->find( $input['comment_id'], $context->scope );
		if ( $input['is_highlighted'] && 'approved' !== Comments::get_state( $comment ) ) {
			throw new ActionException( 'comment_not_public', esc_html__( 'Please approve the comment first.', 'pressylo' ), 409 );
		}
		$this->database->after_rollback(
			static function () use ( $input ): void {
				wp_cache_delete( $input['comment_id'], 'comment_meta' );
			}
		);
		$was = '1' === get_comment_meta( $input['comment_id'], Comments::HIGHLIGHT, true );
		if ( $input['is_highlighted'] ) {
			update_comment_meta( $input['comment_id'], Comments::HIGHLIGHT, '1' );
		} else {
			delete_comment_meta( $input['comment_id'], Comments::HIGHLIGHT );
		}
		$context->record_change( RecordChange::create( 'comment', $input['comment_id'], __( 'A comment', 'pressylo' ), array( 'is_highlighted' => $was ), array( 'is_highlighted' => $input['is_highlighted'] ) ) );
		return Comments::describe( $comment );
	}
}
