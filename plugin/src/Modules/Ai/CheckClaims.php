<?php
/**
 * Looks for claims that need a check.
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
 * AI does not decide what is true. It shows where to look.
 */
final class CheckClaims extends Action {

	private const KINDS = array( 'claim', 'missing', 'one_sided', 'legal', 'headline' );
	private const MOST  = 15;

	/**
	 * What is needed.
	 *
	 * @param WritingHelp $help     Asks.
	 * @param AiAccount   $account  What the service can.
	 * @param AiSettings  $settings Decisions of the owner.
	 */
	public function __construct(
		private readonly WritingHelp $help,
		private readonly AiAccount $account,
		private readonly AiSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.check_claims',
			__( 'Check claims', 'pressylo' ),
			__( 'Lists what a person should look at: claims without a source, missing facts, one-sided or risky words, and a headline that says something else.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'claims' => InputFields::describe_list( self::get_fields() ) ) ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
		);
	}

	/**
	 * What is told about each finding.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_fields(): array {
		return array(
			'kind'   => InputFields::choice( self::KINDS ),
			'text'   => array( 'type' => 'string' ),
			'reason' => array( 'type' => 'string' ),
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
		$may_search = $this->settings->read( 'searches_web' ) && ( $this->account->get()[0] ?? null )?->can_search_web();
		$data       = $this->help->ask( $input['article_id'], $context->actor, AiTask::ClaimCheck, 'You check facts before an article is published. You are strict and fair.', 'List what a person should look at before publishing. Kinds: "claim" for numbers, dates, names, quotes without a source and sentences that contradict each other. "missing" for a fact that readers will miss, such as who, when, where, how much, or the answer of somebody who is accused. "one_sided" for words that take sides, or when only one side speaks. "legal" for accusations and private details that could bring trouble in court. "headline" when the headline promises something else than the text says. ' . ( $may_search ? 'Look on the web for the most important ones and say what serious sources write, with their name. ' : '' ) . 'Copy each sentence exactly into "text". For "missing" it stays empty. The reason is one sentence. The most important ones first, at most fifteen. An empty list when all is well.', array( 'claims' => InputFields::describe_list( self::get_fields() ) ), false, $may_search );
		return array(
			'claims' => array_map(
				static fn( array $claim ): array => array(
					'kind'   => in_array( $claim['kind'] ?? '', self::KINDS, true ) ? $claim['kind'] : 'claim',
					'text'   => AiText::shorten( $claim['text'], 500 ),
					'reason' => AiText::shorten( $claim['reason'], 400 ),
				),
				array_slice( $data['claims'] ?? array(), 0, self::MOST )
			),
		);
	}
}
