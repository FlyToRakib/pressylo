<?php
/**
 * Action: vote.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Modules\Analytics\VisitCounting;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One vote for each browser and day. Who votes again gets only the result.
 */
final class VoteInPoll extends Action {

	/**
	 * What is needed.
	 *
	 * @param PollRepository $table All polls.
	 * @param Polls          $polls Their rules.
	 */
	public function __construct(
		private readonly PollRepository $table,
		private readonly Polls $polls,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'polls.vote_in_poll',
			__( 'Vote in a poll', 'pressylo' ),
			__( 'A reader votes in a poll and gets the result.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'poll_id'   => InputFields::id(),
					'option_id' => InputFields::id(),
				)
			),
			InputFields::describe(
				array(
					'is_open'    => InputFields::flag(),
					'vote_count' => array( 'type' => 'integer' ),
					'options'    => Polls::get_option_schema(),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			is_public: true,
			calls_per_minute: 20
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it has ended.
	 */
	public function run( array $input, ActionContext $context ): array {
		$poll = $this->polls->find_public( $input['poll_id'] );
		if ( ! $poll || ! $poll['is_open'] ) {
			throw new ActionException( 'poll_ended', esc_html__( 'This poll has ended.', 'pressylo' ), 409 );
		}
		if ( ! in_array( $input['option_id'], array_column( $poll['options'], 'id' ), true ) ) {
			throw ActionException::not_found();
		}
		$browser = isset( $_SERVER['HTTP_USER_AGENT'] ) && is_string( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : ''; // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__HTTP_USER_AGENT__ -- Never cached.
		$this->table->vote( $poll['id'], $input['option_id'], VisitCounting::mark_visitor( $context->actor->address, $browser ) );
		return array_intersect_key( $this->polls->find_public( $poll['id'] ) ?? array(), array_flip( array( 'is_open', 'vote_count', 'options' ) ) );
	}
}
