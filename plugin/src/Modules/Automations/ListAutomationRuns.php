<?php
/**
 * Action: list what automations have done.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the reason when a step was left out.
 */
final class ListAutomationRuns extends Action {

	/**
	 * What is needed.
	 *
	 * @param AutomationRunRepository $runs       What was done.
	 * @param AutomationRepository    $table      All automations.
	 * @param ExtensionRegistries     $registries Names of steps.
	 * @param Articles                $articles   Headlines.
	 */
	public function __construct(
		private readonly AutomationRunRepository $runs,
		private readonly AutomationRepository $table,
		private readonly ExtensionRegistries $registries,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.list_automation_runs',
			__( 'Show what automations did', 'pressylo' ),
			__( 'Lists runs of automations, the newest first, with the result of each step.', 'pressylo' ),
			ActionEffect::Read,
			'manage_automations',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'automation_id' => InputFields::id(),
							'status'        => InputFields::choice( array( 'waiting', 'running', 'done', 'skipped', 'failed' ) ),
						),
						array( '-id' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page(
				array(
					'id'            => array( 'type' => 'integer' ),
					'automation_id' => array( 'type' => 'integer' ),
					'name'          => array( 'type' => 'string' ),
					'article_id'    => array( 'type' => 'integer' ),
					'headline'      => array( 'type' => 'string' ),
					'status'        => array( 'type' => 'string' ),
					'created_at'    => array( 'type' => 'string' ),
					'results'       => InputFields::describe_list(
						array(
							'label'   => array( 'type' => 'string' ),
							'status'  => array( 'type' => 'string' ),
							'message' => array( 'type' => 'string' ),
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
		$page  = $this->runs->list( AccessScope::everything(), ListQuery::from_input( $input ) );
		$names = array_column( $this->table->find_many( array_values( array_unique( array_column( $page->rows, 'automation_id' ) ) ), AccessScope::everything() ), 'name', 'id' );
		$steps = $this->registries->automation_steps->get_all();
		return $page->to_output(
			fn( array $run ): array => array(
				'id'            => $run['id'],
				'automation_id' => $run['automation_id'],
				'name'          => $names[ $run['automation_id'] ] ?? '',
				'article_id'    => $run['article_id'],
				'headline'      => wp_specialchars_decode( $this->articles->read_headline( $run['article_id'], $context->actor ), ENT_QUOTES ),
				'status'        => $run['status'],
				'created_at'    => Moment::format( $run['created_at'] ),
				'results'       => array_map(
					static fn( array $result ): array => array(
						'label'   => isset( $steps[ $result['step'] ] ) ? $steps[ $result['step'] ]->get_label() : $result['step'],
						'status'  => $result['status'],
						'message' => $result['message'],
					),
					$run['results']
				),
			)
		);
	}
}
