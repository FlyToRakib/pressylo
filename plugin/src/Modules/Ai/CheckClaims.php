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
			__( 'Lists sentences of an article that a person should check, with the reason.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			DraftWriter::get_claim_schema(),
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
		$may_search = $this->settings->read( 'searches_web' ) && ( $this->account->get()[0] ?? null )?->can_search_web();
		$data       = $this->help->ask( $input['article_id'], $context->actor, AiTask::ClaimCheck, 'You check facts before an article is published. You are strict and fair.', 'List statements that a person should check before publishing: numbers, dates, names, quotes without a source, accusations, and sentences that contradict each other. ' . ( $may_search ? 'Look on the web for the most important ones and say what serious sources write, with their name. ' : '' ) . 'Copy each sentence exactly. The reason is one sentence. The most important ones first, at most ten.', DraftWriter::get_claim_schema()['properties'], false, $may_search );
		return array(
			'claims' => array_map(
				static fn( array $claim ): array => array(
					'text'   => AiText::shorten( $claim['text'], 500 ),
					'reason' => AiText::shorten( $claim['reason'], 400 ),
				),
				array_slice( $data['claims'] ?? array(), 0, 10 )
			),
		);
	}
}
