<?php
/**
 * Shows what I want to hear.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Accounts\OwnAccountAction;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All types that the person can get, with push and email.
 */
final class GetNotificationPreferences extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PreferencesDescription $description Makes the answer.
	 */
	public function __construct( private readonly PreferencesDescription $description ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'platform.get_notification_preferences',
			__( 'Show my notification settings', 'pressylo' ),
			__( 'Shows which notifications you get by push and email, and your quiet hours.', 'pressylo' ),
			ActionEffect::Read,
			array(),
			PreferencesDescription::get_fields()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->description->describe( self::get_user( $context ) );
	}
}
