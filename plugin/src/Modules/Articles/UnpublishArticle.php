<?php
/**
 * Takes an article back.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It becomes a draft. Also for one that is planned.
 */
final class UnpublishArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles      $articles Finds and describes articles.
	 * @param ArticleWriter $writer   Saves articles.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.unpublish_article',
			__( 'Unpublish an article', 'pressylo' ),
			__( 'Takes an article back, so it is a draft again.', 'pressylo' ),
			ActionEffect::Destructive,
			'unpublish_articles',
			InputFields::describe( ArticleFields::get_reference_fields() + array( 'reason' => InputFields::text( 500 ) ), array( 'article_id', 'version' ) ),
			InputFields::describe( Articles::get_fields() ),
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
	 * @throws ActionException When it is not published.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'unpublish_articles', $context->actor );
		if ( ! in_array( $post->post_status, ArticleAccess::PUBLIC_STATES, true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This article is not published.', 'pressylo' ), 409 );
		}
		$context->record_change( $this->writer->save( $post, $row, $input['version'], array(), $context->actor, state: array( 'retracted_at' => null ), core: array( 'post_status' => 'draft' ), reason: sanitize_textarea_field( $input['reason'] ) ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
