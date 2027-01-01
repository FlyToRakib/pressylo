<?php
/**
 * Takes an article out of the trash.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It comes back as a draft, so nothing becomes public by accident.
 */
final class RestoreArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles                 $articles Finds and describes articles.
	 * @param ArticleAccess            $access   Who may do what.
	 * @param ArticleDetailsRepository $details  Rows of articles.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleAccess $access,
		private readonly ArticleDetailsRepository $details,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.restore_article',
			__( 'Take out of the trash', 'pressylo' ),
			__( 'Brings an article back as a draft.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() ),
			InputFields::describe( Articles::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not in the trash.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		if ( ! $this->access->can_delete( $context->actor, $row ) ) {
			throw ActionException::permission_denied();
		}
		if ( 'trash' !== $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not in the trash.', 'pressylo' ), 409 );
		}
		$this->details->update( $post->ID, array(), $input['version'] );
		$was_planned = 'future' === get_post_meta( $post->ID, '_wp_trash_meta_status', true );
		$as_draft    = static fn(): string => 'draft';
		add_filter( 'wp_untrash_post_status', $as_draft, PHP_INT_MAX );
		try {
			$is_done = (bool) wp_untrash_post( $post->ID );
		} finally {
			remove_filter( 'wp_untrash_post_status', $as_draft, PHP_INT_MAX );
		}
		if ( $is_done && $was_planned ) {
			wp_update_post( array( 'ID' => $post->ID ) + ArticleWriter::get_empty_date() );
		}
		if ( ! $is_done ) {
			throw new ActionException( 'not_saved', esc_html__( 'WordPress could not bring this article back.', 'pressylo' ), 409 );
		}
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'status' => 'trash' ), array( 'status' => 'draft' ) ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
