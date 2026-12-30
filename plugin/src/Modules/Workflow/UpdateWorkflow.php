<?php
/**
 * Changes a workflow.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles that are under way go on with the next stage that still exists.
 */
final class UpdateWorkflow extends Action {

	/**
	 * What is needed.
	 *
	 * @param Workflows          $workflows All workflows.
	 * @param SettingsRepository $settings  All settings.
	 * @param WorkflowList       $view      What the app gets.
	 */
	public function __construct(
		private readonly Workflows $workflows,
		private readonly SettingsRepository $settings,
		private readonly WorkflowList $view,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.update_workflow',
			__( 'Change a workflow', 'pressylo' ),
			__( 'Changes stages and checklists of a workflow, chooses the sections that use it, or makes it the usual one.', 'pressylo' ),
			ActionEffect::Write,
			'manage_workflows',
			InputFields::describe(
				array(
					'workflow'    => InputFields::choice( Workflows::KEYS ),
					'stages'      => WorkflowSettings::get_stages_schema(),
					'section_ids' => array(
						'type'     => 'array',
						'items'    => InputFields::id(),
						'maxItems' => 500,
					),
					'is_start'    => array( 'type' => 'boolean' ),
				),
				array( 'workflow' )
			),
			WorkflowList::get_schema(),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the stages are wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$key     = $input['workflow'];
		$changes = array();
		if ( isset( $input['stages'] ) && Workflows::FREE !== $key ) {
			$changes[ $key ] = WorkflowSettings::read_stages( $input['stages'] );
		}
		if ( ! empty( $input['is_start'] ) ) {
			$changes['start_workflow'] = $key;
		}
		list( $before, $after ) = $changes ? $this->settings->update( WorkflowSettings::SECTION, $changes ) : array( array(), array() );
		if ( isset( $input['section_ids'] ) ) {
			$before['section_ids'] = $this->workflows->get_section_choices()[ $key ];
			$after['section_ids']  = array_values( array_unique( $input['section_ids'] ) );
			foreach ( array_diff( $before['section_ids'], $after['section_ids'] ) as $id ) {
				delete_term_meta( max( 1, $id ), Workflows::CHOICE );
			}
			foreach ( array_diff( $after['section_ids'], $before['section_ids'] ) as $id ) {
				if ( ! term_exists( $id, Terms::SECTION ) ) {
					throw ActionException::invalid_input( array( 'section_ids' => esc_html__( 'One of these sections does not exist any more.', 'pressylo' ) ) );
				}
				update_term_meta( $id, Workflows::CHOICE, $key );
			}
		}
		$context->record_change( RecordChange::create( 'settings', 0, $this->workflows->find( $key )->get_label(), $before, $after ) );
		return $this->view->describe();
	}
}
