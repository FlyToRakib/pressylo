<?php
/**
 * Action: change an automation.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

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
 * From now on it has the rights of the person who changes it.
 */
final class UpdateAutomation extends Action {

	/**
	 * What is needed.
	 *
	 * @param Automations $automations Their rules.
	 */
	public function __construct( private readonly Automations $automations ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.update_automation',
			__( 'Change an automation', 'pressylo' ),
			__( 'Changes when it runs and what it does, or switches it on or off.', 'pressylo' ),
			ActionEffect::Write,
			'manage_automations',
			InputFields::describe(
				array(
					'automation_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + InputFields::make_optional( Automations::get_input_fields() ),
				array( 'automation_id', 'version' )
			),
			InputFields::describe( Automations::get_fields() ),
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
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old    = $this->automations->find( $input['automation_id'] );
		$fields = Automations::get_input_fields();
		$new    = $this->automations->save( $old, array_intersect_key( $input, $fields ) + array_intersect_key( $this->automations->describe( $old ), $fields ), $input['version'], $context->actor );
		$context->record_change(
			RecordChange::create(
				'automation',
				$new['id'],
				$new['name'],
				array(
					'is_active' => $old['is_active'],
					'steps'     => count( $old['steps'] ),
				),
				array(
					'is_active' => $new['is_active'],
					'steps'     => count( $new['steps'] ),
				)
			)
		);
		return $this->automations->describe( $new );
	}
}
