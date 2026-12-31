<?php
/**
 * Shows the line with breaking news.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As it is saved.
 */
final class GetBreakingBar extends Action {

	/**
	 * What is needed.
	 *
	 * @param BreakingBar $bar      The line.
	 * @param Articles    $articles Who may know an article.
	 */
	public function __construct(
		private readonly BreakingBar $bar,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.get_breaking_bar',
			__( 'Show the breaking news bar', 'pressylo' ),
			__( 'Shows the items of the breaking news bar with their links and ends.', 'pressylo' ),
			ActionEffect::Read,
			'manage_breaking_bar',
			InputFields::describe( array() ),
			UpdateBreakingBar::get_output_schema()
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
		return UpdateBreakingBar::describe( $this->bar, $this->articles, $context->actor );
	}
}
