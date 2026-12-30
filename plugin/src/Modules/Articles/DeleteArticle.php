<?php
/**
 * Deletes an article forever.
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
 * Only from the trash.
 */
final class DeleteArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles $articles Finds and describes articles.
	 */
	public function __construct( private readonly Articles $articles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.delete_article',
			__( 'Delete forever', 'pressylo' ),
			__( 'Deletes an article in the trash forever, with its versions.', 'pressylo' ),
			ActionEffect::Destructive,
			'delete_articles',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'article_id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial,
			is_interactive_only: true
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
		$post = $this->articles->find_with( $input['article_id'], 'delete_articles', $context->actor )[0];
		if ( 'trash' !== $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Please move the article to the trash first.', 'pressylo' ), 409 );
		}
		if ( ! wp_delete_post( $post->ID, true ) ) {
			throw new ActionException( 'not_saved', esc_html__( 'WordPress could not delete this article.', 'pressylo' ), 409 );
		}
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'status' => 'trash' ), array() ) );
		return array( 'article_id' => $post->ID );
	}
}
