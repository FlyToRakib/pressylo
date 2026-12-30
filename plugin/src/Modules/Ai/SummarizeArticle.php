<?php
/**
 * Says shortly what an article says.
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
 * As a suggestion.
 */
final class SummarizeArticle extends Action {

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
			'ai.summarize_article',
			__( 'Summarise an article', 'pressylo' ),
			__( 'A short summary and the most important facts.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'summary'    => array( 'type' => 'string' ),
					'key_points' => WritingHelp::get_text_list(),
				)
			),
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
		$data = $this->help->ask(
			$input['article_id'],
			$context->actor,
			AiTask::WritingHelp,
			'You are an editor of this newspaper.',
			'Write a summary of 60 to 100 words, and three to five key points. Each key point is one short sentence with a fact.',
			array(
				'summary'    => array( 'type' => 'string' ),
				'key_points' => WritingHelp::get_text_list(),
			)
		);
		return array(
			'summary'    => AiText::clean_paragraphs( $data['summary'] ?? '' ),
			'key_points' => array_slice( AiText::clean_list( $data['key_points'] ?? array(), 250 ), 0, 6 ),
		);
	}
}
