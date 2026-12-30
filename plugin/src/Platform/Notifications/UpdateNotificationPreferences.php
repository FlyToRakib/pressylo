<?php
/**
 * Changes what I want to hear.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Accounts\OwnAccountAction;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what is sent changes.
 */
final class UpdateNotificationPreferences extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries              $registries  All types.
	 * @param NotificationPreferenceRepository $preferences What people want.
	 * @param PreferencesDescription           $description Makes the answer.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationPreferenceRepository $preferences,
		private readonly PreferencesDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.update_notification_preferences',
			__( 'Change my notification settings', 'pressylo' ),
			__( 'Changes which notifications you get by push and email, and your quiet hours.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'choices'  => array(
						'maxItems' => 200,
						'default'  => array(),
					) + InputFields::describe_list(
						array(
							'type'    => InputFields::text( 100, 1 ),
							'channel' => InputFields::choice( array_column( Channel::cases(), 'value' ) ),
							'is_on'   => array( 'type' => 'boolean' ),
						)
					),
					'schedule' => InputFields::describe( PreferencesDescription::get_schedule_fields() ),
				),
				array()
			),
			InputFields::describe( PreferencesDescription::get_fields() ),
			is_audited: false,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   What changes.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When a message cannot be switched off.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		foreach ( $input['choices'] as $choice ) {
			$type = $this->registries->notification_types->find( $choice['type'] );
			if ( ! $type instanceof NotificationType ) {
				throw ActionException::not_found();
			}
			if ( $type->is_required() ) {
				throw ActionException::invalid_input( array( 'choices' => esc_html__( 'Messages about the security of your account cannot be switched off.', 'pressylo' ) ) );
			}
			$this->preferences->save_channel( $user->ID, $type, Channel::from( $choice['channel'] ), $choice['is_on'] );
		}
		if ( isset( $input['schedule'] ) ) {
			$this->preferences->save_schedule( $user->ID, new DeliverySchedule( ...array_intersect_key( $input['schedule'], PreferencesDescription::get_schedule_fields() ) ) );
		}
		return $this->description->describe( $user );
	}
}
