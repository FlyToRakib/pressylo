<?php
/**
 * Connects an AI service.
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
 * The service checks the keys first. They are kept encrypted and never shown again.
 */
final class ConnectAiProvider extends Action {

	/**
	 * What is needed.
	 *
	 * @param ConnectedAiKeys $keys Checks keys.
	 */
	public function __construct( private readonly ConnectedAiKeys $keys ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.connect_ai_provider',
			__( 'Connect an AI service', 'pressylo' ),
			__( 'Connects a service, or gives it new keys. There is one at a time.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ai',
			InputFields::describe(
				array(
					'provider' => InputFields::text( 40, 1 ),
					'keys'     => array(
						'type'     => 'array',
						'maxItems' => 10,
						'items'    => InputFields::describe(
							array(
								'name'  => InputFields::text( 50, 1 ),
								'value' => InputFields::text( 2000 ),
							)
						),
					),
				)
			),
			InputFields::describe( array( 'is_connected' => InputFields::flag() ) ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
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
		$provider = $this->keys->connect( $input['provider'], array_column( $input['keys'], 'value', 'name' ), $context->actor->user_id );
		$context->record_change( RecordChange::create( 'connected_account', 0, $provider->get_label(), array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		return array( 'is_connected' => true );
	}
}
