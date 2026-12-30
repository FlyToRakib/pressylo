<?php
/**
 * All workflows for the settings.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the sections that use each one.
 */
final class WorkflowList {

	/**
	 * What is needed.
	 *
	 * @param Workflows $workflows All workflows.
	 */
	public function __construct( private readonly Workflows $workflows ) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text = array( 'type' => 'string' );
		$flag = array( 'type' => 'boolean' );
		return InputFields::describe(
			array(
				'workflows' => InputFields::describe_list(
					array(
						'key'         => $text,
						'label'       => $text,
						'is_start'    => $flag,
						'section_ids' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
						'stages'      => array_diff_key( WorkflowSettings::get_stages_schema(), array( 'minItems' => 0 ) ),
					)
				),
				'rules'     => InputFields::describe_list(
					array(
						'key'          => $text,
						'label'        => $text,
						'is_automatic' => $flag,
					)
				),
			)
		);
	}

	/**
	 * All of them.
	 *
	 * @return array{workflows: list<array<string, mixed>>, rules: list<array<string, mixed>>}
	 */
	public function describe(): array {
		$choices = $this->workflows->get_section_choices();
		$start   = $this->workflows->get_start_key();
		return array(
			'workflows' => array_map(
				static fn( Workflow $workflow ): array => array(
					'key'         => $workflow->key,
					'label'       => $workflow->get_label(),
					'is_start'    => $start === $workflow->key,
					'section_ids' => $choices[ $workflow->key ],
					'stages'      => $workflow->is_free() ? array() : array_map( self::describe_stage( ... ), $workflow->stages ),
				),
				$this->workflows->get_all()
			),
			'rules'     => array_map(
				static fn( ChecklistRule $rule ): array => array(
					'key'          => $rule->value,
					'label'        => $rule->get_label(),
					'is_automatic' => $rule->is_automatic(),
				),
				ChecklistRule::cases()
			),
		);
	}

	/**
	 * One stage as it is stored.
	 *
	 * @param WorkflowStage $stage A stage.
	 * @return array<string, mixed>
	 */
	private static function describe_stage( WorkflowStage $stage ): array {
		return array(
			'key'                => $stage->stage->value,
			'checklist'          => $stage->checklist,
			'time_limit_hours'   => $stage->time_limit_hours,
			'needs_other_person' => $stage->needs_other_person,
		);
	}
}
