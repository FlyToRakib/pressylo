<?php
/**
 * Confirms a sentence that AI has written.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The audit log keeps who has checked it.
 */
final class ConfirmAiClaim extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles          $articles Finds articles.
	 * @param AiDraftRepository $drafts   What AI writes.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly AiDraftRepository $drafts,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.confirm_ai_claim',
			__( 'Confirm a claim', 'pressylo' ),
			__( 'A person has checked a sentence that no source supports.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'number'     => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 100,
					),
				)
			),
			InputFields::describe( array( 'open_count' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such sentence.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post   = $this->articles->find_editable( $input['article_id'], $context->actor )[0];
		$draft  = $this->drafts->find_for( $post->ID );
		$claims = $draft['claims'] ?? array();
		if ( ! $draft || ! isset( $claims[ $input['number'] ] ) ) {
			throw ActionException::not_found();
		}
		$claims[ $input['number'] ]['is_confirmed'] = true;
		$open                                       = count( array_filter( $claims, static fn( array $claim ): bool => ! $claim['is_confirmed'] ) );
		$this->drafts->update(
			$draft['id'],
			array(
				'claims'     => $claims,
				'open_count' => $open,
			),
			$draft['lock_version']
		);
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'checked_claim' => '' ), array( 'checked_claim' => $claims[ $input['number'] ]['text'] ?: $claims[ $input['number'] ]['reason'] ) ) ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Both are texts.
		return array( 'open_count' => $open );
	}
}
