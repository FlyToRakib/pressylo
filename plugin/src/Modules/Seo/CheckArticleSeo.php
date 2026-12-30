<?php
/**
 * Check an article for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class CheckArticleSeo extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles          $articles Finds the article.
	 * @param ArticleSearchView $view     What is answered.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleSearchView $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.check_article_seo',
			__( 'Check an article for search engines', 'pressylo' ),
			__( 'Shows how an article will look in search results, and what can be better.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			ArticleSearchView::get_schema()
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
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		return $this->view->describe( $post, $row['lock_version'] );
	}
}
