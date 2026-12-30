<?php
/**
 * Disconnects the AI service.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything else works without it.
 */
final class DisconnectAiProvider extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiAccount $account The service.
	 */
	public function __construct( private readonly AiAccount $account ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.disconnect_ai_provider',
			__( 'Disconnect the AI service', 'pressylo' ),
			__( 'Forgets the service and its keys.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ai',
			InputFields::describe( array() ),
			InputFields::describe( array( 'is_connected' => InputFields::flag() ) ),
			AuditGroup::Security,
			needs_confirmation: true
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
		$account = $this->account->get();
		$this->account->forget();
		$context->record_change( RecordChange::create( 'connected_account', 0, $account ? $account[0]->get_label() : __( 'AI', 'pressylo' ), array( 'is_connected' => true ), array( 'is_connected' => false ) ) );
		return array( 'is_connected' => false );
	}
}
