<?php
/**
 * Moves an article to the trash.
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
 * WordPress deletes it after some weeks. Until then it can come back.
 */
final class TrashArticle extends Action {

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
			'articles.trash_article',
			__( 'Move to the trash', 'pressylo' ),
			__( 'Moves an article to the trash. Readers do not see it any more.', 'pressylo' ),
			ActionEffect::Destructive,
			'access_newsroom',
			InputFields::describe( ArticleFields::get_reference_fields() ),
			InputFields::describe( array( 'article_id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not allowed.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		if ( ! $this->access->can_delete( $context->actor, $row ) ) {
			throw ActionException::permission_denied();
		}
		if ( 'trash' === $post->post_status ) {
			throw new ActionException( 'in_trash', esc_html__( 'This article is already in the trash.', 'pressylo' ), 409 );
		}
		$this->details->update( $post->ID, array(), $input['version'] );
		if ( ! wp_trash_post( $post->ID ) ) {
			throw new ActionException( 'not_saved', esc_html__( 'WordPress could not move this article to the trash.', 'pressylo' ), 409 );
		}
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'status' => $post->post_status ), array( 'status' => 'trash' ) ) );
		return array( 'article_id' => $post->ID );
	}
}
