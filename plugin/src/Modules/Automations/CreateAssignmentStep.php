<?php
/**
 * Step: create an assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\AutomationStep;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For one person, or for a desk to choose.
 */
final class CreateAssignmentStep extends AutomationStep {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'create_assignment';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Create an assignment', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'manage_assignments';
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'title'  => array(
				'label'       => __( 'Title', 'pressylo' ),
				'kind'        => 'text',
				'help'        => __( '{headline}, {url} and {date} are filled in.', 'pressylo' ),
				'is_required' => true,
			),
			'text'   => array(
				'label' => __( 'What to do', 'pressylo' ),
				'kind'  => 'long_text',
			),
			'people' => array(
				'label'       => __( 'Who', 'pressylo' ),
				'kind'        => 'person',
				'is_required' => true,
			),
			'hours'  => array(
				'label'   => __( 'Until when', 'pressylo' ),
				'kind'    => 'choice',
				'choices' => array(
					array(
						'value' => '',
						'label' => __( 'No deadline', 'pressylo' ),
					),
					array(
						'value' => '4',
						'label' => __( 'In 4 hours', 'pressylo' ),
					),
					array(
						'value' => '24',
						'label' => __( 'In one day', 'pressylo' ),
					),
					array(
						'value' => '168',
						'label' => __( 'In one week', 'pressylo' ),
					),
				),
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When there is nothing to do.
	 */
	public function run( StepContext $context, array $settings ): string {
		$hours = (int) $settings['hours'];
		$context->run(
			'assignments.create_assignment',
			array(
				'title'       => mb_substr( $settings['title'], 0, 300 ),
				'brief'       => $settings['text'],
				'assignee_id' => (int) $settings['people'],
			) + ( $hours ? array( 'due_at' => gmdate( DATE_ATOM, time() + $hours * HOUR_IN_SECONDS ) ) : array() )
		);
		return __( 'The assignment was created.', 'pressylo' );
	}
}
