<?php
/**
 * Action: create an automation.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It works with the rights of the person who creates it.
 */
final class CreateAutomation extends Action {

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
			'automations.create_automation',
			__( 'Create an automation', 'pressylo' ),
			__( 'When something happens or at a time, up to five steps are done by themselves.', 'pressylo' ),
			ActionEffect::Write,
			'manage_automations',
			InputFields::describe( Automations::get_input_fields(), array( 'name', 'steps' ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$automation = $this->automations->save( null, $input + array( 'conditions' => array() ), 0, $context->actor );
		$context->record_change( RecordChange::create( 'automation', $automation['id'], $automation['name'], array(), array( 'is_active' => $automation['is_active'] ) ) );
		return $this->automations->describe( $automation );
	}
}
