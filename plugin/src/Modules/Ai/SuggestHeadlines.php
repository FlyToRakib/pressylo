<?php
/**
 * Suggests headlines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A person chooses one.
 */
final class SuggestHeadlines extends Action {

	/**
	 * What is needed.
	 *
	 * @param WritingHelp $help Asks.
	 */
	public function __construct( private readonly WritingHelp $help ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.suggest_headlines',
			__( 'Suggest headlines', 'pressylo' ),
			__( 'Five headlines for an article, each with another idea.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'headlines' => WritingHelp::get_text_list() ) ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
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
		$data = $this->help->ask( $input['article_id'], $context->actor, AiTask::WritingHelp, 'You are the best headline writer of this newspaper.', 'Write five headlines for this article, each with another idea. Every one is true, clear and at most 70 letters. No question marks, no clickbait.', array( 'headlines' => WritingHelp::get_text_list() ) );
		return array( 'headlines' => array_slice( AiText::clean_list( $data['headlines'] ?? array(), 200 ), 0, 5 ) );
	}
}
