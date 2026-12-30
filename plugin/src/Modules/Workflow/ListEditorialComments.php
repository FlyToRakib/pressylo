<?php
/**
 * Shows what colleagues say about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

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
 * Everybody who sees the article sees them.
 */
final class ListEditorialComments extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles          $articles Finds articles.
	 * @param EditorialComments $view     What the app gets.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly EditorialComments $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.list_editorial_comments',
			__( 'Show comments of colleagues', 'pressylo' ),
			__( 'Lists the internal comments of an article with their answers.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			EditorialComments::get_schema()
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
		$this->articles->find( $input['article_id'], $context->actor );
		return $this->view->list( $input['article_id'] );
	}
}
