<?php
/**
 * Confirms that a person has read an article.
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
 * For articles that came from AI or another app.
 */
final class MarkArticleAsReviewed extends Action {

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
			'articles.mark_article_as_reviewed',
			__( 'Mark as read', 'pressylo' ),
			__( 'Confirms that a person has checked an article.', 'pressylo' ),
			ActionEffect::Write,
			'publish_articles',
			InputFields::describe( ArticleFields::get_reference_fields() ),
			InputFields::describe( Articles::get_fields() ),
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
	 * @throws ActionException When there is no such article.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'publish_articles', $context->actor );
		$state              = array(
			'needs_review'  => false,
			'review_limits' => '',
			'reviewed_by'   => $context->actor->user_id,
			'reviewed_at'   => gmdate( 'Y-m-d H:i:s' ),
		);
		$this->writer->save( $post, $row, $input['version'], array(), $context->actor, keeps_version: false, state: $state );
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'needs_review' => $row['needs_review'] ), array( 'needs_review' => false ) ) );
		return $this->articles->describe( $post->ID, $context->actor );
	}
}
