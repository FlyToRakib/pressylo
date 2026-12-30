<?php
/**
 * Shows an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With everything that the editor needs.
 */
final class GetArticle extends Action {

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
			'articles.get_article',
			__( 'Show an article', 'pressylo' ),
			__( 'Shows the text and all details of an article.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( Articles::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->articles->describe( $input['article_id'], $context->actor );
	}
}
