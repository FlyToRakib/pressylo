<?php
/**
 * Shows where an article is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stages, checklist and what this person may do now.
 */
final class GetArticleProgress extends Action {

	/**
	 * What is needed.
	 *
	 * @param ProgressDescription $description What the app gets.
	 */
	public function __construct( private readonly ProgressDescription $description ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.get_article_progress',
			__( 'Show the progress of an article', 'pressylo' ),
			__( 'Shows stage, next stage, checklist, what is missing and what people have done.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			ProgressDescription::get_schema()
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
		return $this->description->describe( $input['article_id'], $context->actor );
	}
}
