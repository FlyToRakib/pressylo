<?php
/**
 * Shows all articles by their stage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what is not published. The newest ones of each stage.
 */
final class GetWorkflowBoard extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles              $articles  Finds articles.
	 * @param ArticleProgress       $progress  The rules.
	 * @param Workflows             $workflows Which stages there are.
	 * @param StageChangeRepository $changes   Since when they wait.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleProgress $progress,
		private readonly Workflows $workflows,
		private readonly StageChangeRepository $changes,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text  = array( 'type' => 'string' );
		$flag  = array( 'type' => 'boolean' );
		$words = array(
			'type'  => 'array',
			'items' => $text,
		);
		$card  = Articles::get_list_fields() + array(
			'waits_since'   => $text,
			'next_stage'    => $text,
			'may_send'      => $flag,
			'return_stages' => $words,
			'may_spike'     => $flag,
		);
		return new ActionDefinition(
			'workflow.get_workflow_board',
			__( 'Show the board', 'pressylo' ),
			__( 'Shows unpublished articles in columns, one for each stage.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'section_id' => InputFields::id( 0 ),
					'desk_id'    => InputFields::id( 0 ),
					'author_id'  => InputFields::id( 0 ),
				),
				array()
			),
			InputFields::describe(
				array(
					'columns' => InputFields::describe_list(
						array(
							'stage'    => $text,
							'has_more' => $flag,
							'items'    => InputFields::describe_list( $card ),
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
		$filters = array_filter( array_intersect_key( $input, array_flip( array( 'section_id', 'desk_id', 'author_id' ) ) ) );
		$columns = array();
		foreach ( $this->list_stages() as $stage ) {
			$page = $this->articles->list(
				$context->actor,
				new ListQuery(
					$filters + array(
						'stage'       => $stage->value,
						'is_in_trash' => false,
					),
					'updated',
					limit: 50
				)
			);
			if ( ! $page->rows && in_array( $stage, array( ArticleStage::Returned, ArticleStage::Spiked ), true ) ) {
				continue;
			}
			$columns[] = array(
				'stage'    => $stage->value,
				'has_more' => null !== $page->next_cursor,
				'items'    => $this->describe_cards( $page->rows, $context->actor ),
			);
		}
		return array( 'columns' => $columns );
	}

	/**
	 * Stages of all workflows that are in use, in their order.
	 *
	 * @return list<ArticleStage>
	 */
	private function list_stages(): array {
		$used = array();
		$keys = array_keys( array_filter( $this->workflows->get_section_choices() ) );
		foreach ( array_unique( array( $this->workflows->get_start_key(), ...$keys ) ) as $key ) {
			$used = array( ...$used, ...array_column( $this->workflows->find( $key )->stages, 'stage' ) );
		}
		// What lies in a stage that nobody uses any more must not get lost.
		return array_values( array_filter( ArticleStage::cases(), static fn( ArticleStage $stage ): bool => in_array( $stage, $used, true ) || in_array( $stage, array( ArticleStage::Writing, ArticleStage::Returned, ArticleStage::SectionEdit, ArticleStage::Scheduled ), true ) ) );
	}

	/**
	 * Cards with what the person may do.
	 *
	 * @param list<array<string, mixed>> $rows  Rows of articles.
	 * @param Actor                      $actor Who is asking.
	 * @return list<array<string, mixed>>
	 */
	private function describe_cards( array $rows, Actor $actor ): array {
		$moments = $this->changes->get_moments( array_column( $rows, 'id' ) );
		$by_id   = array_column( $rows, null, 'id' );
		return array_map(
			function ( array $card ) use ( $by_id, $moments, $actor ): array {
				$row  = $by_id[ $card['id'] ];
				$next = $this->progress->find_next( $row );
				return $card + array(
					'waits_since'   => $moments[ $card['id'] ] ?? $row['updated_at'],
					'next_stage'    => $next->value ?? '',
					'may_send'      => $next && $this->progress->may_send( $row, $actor ),
					'return_stages' => array_column( $this->progress->get_ways_back( $row, $actor ), 'value' ),
					'may_spike'     => $this->progress->may_spike( $row, $actor ),
				);
			},
			$this->articles->describe_all( $rows )
		);
	}
}
