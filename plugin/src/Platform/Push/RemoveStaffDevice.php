<?php
/**
 * Switches push messages off for this device.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Forgets the address of the device.
 */
final class RemoveStaffDevice extends Action {

	/**
	 * What is needed.
	 *
	 * @param PushSubscriptionRepository $devices All devices.
	 */
	public function __construct( private readonly PushSubscriptionRepository $devices ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.remove_staff_device',
			__( 'Switch off push messages', 'pressylo' ),
			__( 'Sends no more push messages to this device.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( array( 'endpoint' => InputFields::text( 1000, 10 ) ) ),
			InputFields::describe( array( 'is_on' => array( 'type' => 'boolean' ) ) ),
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Address of the device.
	 * @param ActionContext        $context Who is asking.
	 * @return array{is_on: bool}
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->devices->delete_by_address( $context->actor->user_id, $input['endpoint'] );
		return array( 'is_on' => false );
	}
}
