<?php
/**
 * Lists AI services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With what each one can do, and what the owner has decided.
 */
final class ListAiProviders extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiAccount  $account  The services.
	 * @param AiSettings $settings Decisions of the owner.
	 */
	public function __construct(
		private readonly AiAccount $account,
		private readonly AiSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.list_ai_providers',
			__( 'List AI services', 'pressylo' ),
			__( 'AI services that can be connected, and the tasks that AI can do.', 'pressylo' ),
			ActionEffect::Read,
			'manage_ai',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'providers' => InputFields::describe_list( AiAccount::get_fields() ),
					'tasks'     => InputFields::describe_list(
						array(
							'key'            => array( 'type' => 'string' ),
							'label'          => array( 'type' => 'string' ),
							'automatic_text' => array( 'type' => 'string' ),
							'level'          => array( 'type' => 'string' ),
							'is_strong'      => InputFields::flag(),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- There is nothing to choose.
		$tasks = array();
		foreach ( AiTask::cases() as $task ) {
			$tasks[] = array(
				'key'            => $task->value,
				'label'          => $task->get_label(),
				'automatic_text' => $task->get_automatic_text(),
				'level'          => $this->settings->get_level( $task )->value,
				'is_strong'      => $this->settings->is_strong( $task ),
			);
		}
		return array(
			'providers' => $this->account->describe_all(),
			'tasks'     => $tasks,
		);
	}
}
