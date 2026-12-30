<?php
/**
 * Hides the next steps on Home.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They disappear for everybody.
 */
final class CloseNextSteps extends Action {

	/**
	 * What is needed.
	 *
	 * @param SetupProgress $progress Where it is kept.
	 */
	public function __construct( private readonly SetupProgress $progress ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.close_next_steps',
			__( 'Hide the next steps', 'pressylo' ),
			__( 'Removes the list of next steps from Home.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			array(
				'type'       => 'object',
				'properties' => array(),
			),
			InputFields::describe( array( 'are_next_steps_closed' => array( 'type' => 'boolean' ) ) ),
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Empty.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.Found -- There is nothing to send.
		$this->progress->close_next_steps();
		return array( 'are_next_steps_closed' => true );
	}
}
