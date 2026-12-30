<?php
/**
 * Writes the sentences below a headline.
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
final class WriteStandfirst extends Action {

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
			'ai.write_standfirst',
			__( 'Write a standfirst', 'pressylo' ),
			__( 'One or two sentences that stand below the headline.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'standfirst' => array( 'type' => 'string' ) ) ),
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
		$data = $this->help->ask( $input['article_id'], $context->actor, AiTask::WritingHelp, 'You are an editor of this newspaper.', 'Write the standfirst: one or two sentences below the headline, at most 200 letters. It says what matters most and does not repeat the headline.', array( 'standfirst' => array( 'type' => 'string' ) ) );
		return array( 'standfirst' => AiText::shorten( $data['standfirst'] ?? '', 500 ) );
	}
}
