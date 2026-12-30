<?php
/**
 * Improves a part of a text.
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
 * The person sees both and chooses.
 */
final class ImproveText extends Action {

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
			'ai.improve_text',
			__( 'Improve a text', 'pressylo' ),
			__( 'Makes a part of an article shorter, longer, simpler or correct, or follows an own wish.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe(
				array(
					'article_id'  => InputFields::id(),
					'text'        => InputFields::text( 20000, 1 ),
					'change'      => InputFields::choice( array( 'correct', 'shorter', 'longer', 'simpler', 'house_style', 'own' ) ),
					'instruction' => InputFields::text( 1000 ),
				),
				array( 'article_id', 'text', 'change' )
			),
			InputFields::describe( array( 'text' => array( 'type' => 'string' ) ) ),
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
		$wish = match ( $input['change'] ) {
			'correct'     => 'Correct spelling, grammar and punctuation. Change nothing else.',
			'shorter'     => 'Make it about a third shorter. Keep every important fact.',
			'longer'      => 'Explain it in more detail, only with facts that stand in the article.',
			'simpler'     => 'Say it in simple words and short sentences.',
			'house_style' => 'Rewrite it in the style of the house.',
			default       => "Do this: {$input['instruction']}",
		};
		$data = $this->help->ask( $input['article_id'], $context->actor, AiTask::WritingHelp, 'You are an editor and improve one part of an article.', AiInstructions::mark( 'part', $input['text'] ) . "\n\nWork only on this part of the article. {$wish} Quotes, names and numbers stay exactly the same. Keep HTML tags that stand there and add no others. Give back only the new part.", array( 'text' => array( 'type' => 'string' ) ) );
		return array( 'text' => trim( wp_kses_post( $data['text'] ?? '' ) ) );
	}
}
