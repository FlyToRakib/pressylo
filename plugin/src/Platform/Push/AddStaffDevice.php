<?php
/**
 * Switches push messages on for this device.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Auth\UserSession;
use Pressylo\Platform\Crypto\Base64Url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The device belongs to the session in which it was switched on.
 */
final class AddStaffDevice extends Action {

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
			'platform.add_staff_device',
			__( 'Switch on push messages', 'pressylo' ),
			__( 'Sends push messages to this device until you sign out.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'endpoint' => InputFields::text( 1000, 10 ),
					'key'      => InputFields::text( 100, 80 ),
					'secret'   => InputFields::text( 30, 20 ),
				)
			),
			InputFields::describe( array( 'is_on' => array( 'type' => 'boolean' ) ) ),
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   What the browser tells.
	 * @param ActionContext        $context Who is asking.
	 * @return array{is_on: bool}
	 * @throws ActionException When it is no device.
	 */
	public function run( array $input, ActionContext $context ): array {
		$session = UserSession::find_current();
		$key     = Base64Url::decode( $input['key'] );
		$secret  = Base64Url::decode( $input['secret'] );
		if ( ! $session || ! self::is_service( $input['endpoint'] ) || 65 !== strlen( (string) $key ) || 16 !== strlen( (string) $secret ) ) {
			throw new ActionException( 'invalid_device', esc_html__( 'This browser cannot get push messages.', 'pressylo' ), 422 );
		}
		$this->devices->save_for_staff( $context->actor->user_id, $session->id, $input['endpoint'], $input['key'], $input['secret'] );
		return array( 'is_on' => true );
	}

	/**
	 * Whether an address can belong to a push service. The address itself is
	 * checked again before each message.
	 *
	 * @param string $endpoint Address that the browser has told.
	 */
	private static function is_service( string $endpoint ): bool {
		return str_starts_with( $endpoint, 'https://' ) && false !== wp_http_validate_url( (string) $endpoint );
	}
}
