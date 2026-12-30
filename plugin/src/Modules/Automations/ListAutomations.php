<?php
/**
 * Action: list automations.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With everything that a person can choose.
 */
final class ListAutomations extends Action {

	/**
	 * What is needed.
	 *
	 * @param Automations          $automations Their rules.
	 * @param AutomationRepository $table       All automations.
	 * @param ExtensionRegistries  $registries  Events and steps.
	 */
	public function __construct(
		private readonly Automations $automations,
		private readonly AutomationRepository $table,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.list_automations',
			__( 'Show automations', 'pressylo' ),
			__( 'Lists all automations, the events they can wait for and the steps they can do.', 'pressylo' ),
			ActionEffect::Read,
			'manage_automations',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'automations' => InputFields::describe_list( Automations::get_fields() ),
					'events'      => InputFields::describe_list(
						array(
							'event'       => array( 'type' => 'string' ),
							'label'       => array( 'type' => 'string' ),
							'has_article' => InputFields::flag(),
						)
					),
					'steps'       => InputFields::describe_list(
						array(
							'step'          => array( 'type' => 'string' ),
							'label'         => array( 'type' => 'string' ),
							'needs_article' => InputFields::flag(),
							'fields'        => InputFields::describe_list(
								array(
									'name'        => array( 'type' => 'string' ),
									'label'       => array( 'type' => 'string' ),
									'kind'        => InputFields::choice( array( 'text', 'long_text', 'choice', 'people' ) ),
									'help'        => array( 'type' => 'string' ),
									'is_required' => InputFields::flag(),
									'choices'     => InputFields::describe_list(
										array(
											'value' => array( 'type' => 'string' ),
											'label' => array( 'type' => 'string' ),
										)
									),
								)
							),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		$events = array();
		foreach ( $this->registries->public_events->get_all() as $key => $event ) {
			$events[] = array(
				'event'       => $key,
				'label'       => $event->label,
				'has_article' => $event->has_article,
			);
		}
		$steps = array();
		foreach ( $this->registries->automation_steps->get_all() as $key => $step ) {
			$fields = array();
			foreach ( $step->get_fields() as $name => $field ) {
				$fields[] = array( 'name' => $name ) + $field + array(
					'help'        => '',
					'is_required' => false,
					'choices'     => array(),
				);
			}
			$steps[] = array(
				'step'          => $key,
				'label'         => $step->get_label(),
				'needs_article' => $step->needs_article(),
				'fields'        => $fields,
			);
		}
		$page = $this->table->list( AccessScope::everything(), ListQuery::from_input( array( 'limit' => 100 ) ) );
		return array(
			'automations' => array_map( $this->automations->describe( ... ), $page->rows ),
			'events'      => $events,
			'steps'       => $steps,
		);
	}
}
