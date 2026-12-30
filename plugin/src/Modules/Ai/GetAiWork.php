<?php
/**
 * Shows what AI has done in an article.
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
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The draft, open claims and what can be undone.
 */
final class GetAiWork extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles           $articles Finds articles.
	 * @param AiDraftRepository  $drafts   What AI writes.
	 * @param AiChangeRepository $changes  What AI has filled in.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly AiDraftRepository $drafts,
		private readonly AiChangeRepository $changes,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.get_ai_work',
			__( 'See what AI has done', 'pressylo' ),
			__( 'State of a draft that AI writes, claims to check, and what AI has filled in.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'kind'    => array( 'type' => 'string' ),
					'status'  => InputFields::choice( array( 'none', 'working', 'failed', 'finished' ) ),
					'problem' => array( 'type' => 'string' ),
					'steps'   => InputFields::describe_list(
						array(
							'label'   => array( 'type' => 'string' ),
							'is_done' => InputFields::flag(),
						)
					),
					'sources' => InputFields::describe_list(
						array(
							'title'       => array( 'type' => 'string' ),
							'url'         => array( 'type' => 'string' ),
							'is_readable' => InputFields::flag(),
						)
					),
					'claims'  => InputFields::describe_list(
						array(
							'number'       => array( 'type' => 'integer' ),
							'text'         => array( 'type' => 'string' ),
							'reason'       => array( 'type' => 'string' ),
							'is_confirmed' => InputFields::flag(),
						)
					),
					'changes' => InputFields::describe_list(
						array(
							'id'           => array( 'type' => 'integer' ),
							'label'        => array( 'type' => 'string' ),
							'fields'       => WritingHelp::get_text_list(),
							'is_automatic' => InputFields::flag(),
							'created_at'   => array( 'type' => 'string' ),
						)
					),
				)
			)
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
		$post    = $this->articles->find( $input['article_id'], $context->actor )[0];
		$draft   = $this->drafts->find_for( $post->ID );
		$steps   = array();
		$is_done = true;
		foreach ( $draft ? AiDraftStep::get_all_for( $draft['kind'] ) : array() as $step ) {
			$is_done = $is_done && $draft && ( 'finished' === $draft['status'] || $step->value !== $draft['step'] );
			$steps[] = array(
				'label'   => $step->get_label(),
				'is_done' => $is_done,
			);
		}
		$open   = $draft ? DraftWriter::find_open_claims( $draft, $post->post_content ) : array();
		$claims = array();
		foreach ( $draft['claims'] ?? array() as $number => $claim ) {
			// A sentence that is gone needs no check any more.
			if ( $claim['is_confirmed'] || in_array( $number, $open, true ) ) {
				$claims[] = array( 'number' => $number ) + $claim;
			}
		}
		return array(
			'kind'    => $draft['kind'] ?? '',
			'status'  => $draft['status'] ?? 'none',
			'problem' => $draft['problem'] ?? '',
			'steps'   => $steps,
			'sources' => array_map(
				static fn( array $source ): array => array(
					'title'       => $source['title'],
					'url'         => $source['url'],
					'is_readable' => '' !== $source['title'] || '' !== $source['text'],
				),
				$draft['work']['sources'] ?? array()
			),
			'claims'  => $claims,
			'changes' => array_map(
				static fn( array $change ): array => array(
					'id'           => $change['id'],
					'label'        => AiTask::tryFrom( $change['task'] )?->get_label() ?? '',
					'fields'       => array_keys( $change['new_values'] ),
					'is_automatic' => $change['is_automatic'],
					'created_at'   => Moment::format( $change['created_at'] ),
				),
				$this->changes->get_for( $post->ID )
			),
		);
	}
}
