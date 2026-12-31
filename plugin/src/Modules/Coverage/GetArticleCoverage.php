<?php
/**
 * Shows in which special coverage an article stands.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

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
 * For the panel of the article.
 */
final class GetArticleCoverage extends Action {

	/**
	 * What is needed.
	 *
	 * @param ArticleCoverage $coverage The work.
	 */
	public function __construct( private readonly ArticleCoverage $coverage ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.get_article_coverage',
			__( 'Show the special coverage of an article', 'pressylo' ),
			__( 'Shows in which packages of special coverage an article stands.', 'pressylo' ),
			ActionEffect::Read,
			'manage_coverage',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( ArticleCoverage::get_fields() )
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
		return $this->coverage->describe( $input['article_id'], $context->actor );
	}
}
