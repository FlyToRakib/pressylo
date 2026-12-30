<?php
/**
 * What a person has chosen, for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Push\PushKey;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same answer for looking and for changing.
 */
final class PreferencesDescription {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries              $registries  All types.
	 * @param NotificationPreferenceRepository $preferences What people want.
	 * @param Policy                           $policy      Which types a person can get.
	 * @param PushKey                          $key         Public key for browsers.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationPreferenceRepository $preferences,
		private readonly Policy $policy,
		private readonly PushKey $key,
	) {
	}

	/**
	 * Fields of the answer.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		$flag = array( 'type' => 'boolean' );
		return array(
			'types'    => InputFields::describe_list(
				array(
					'type'        => $text,
					'label'       => $text,
					'is_required' => $flag,
					'push'        => $flag,
					'email'       => $flag,
				)
			),
			'schedule' => InputFields::describe( self::get_schedule_fields() ),
			'push_key' => $text,
		);
	}

	/**
	 * Fields of the times.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_schedule_fields(): array {
		$hour = array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 23,
		);
		return array(
			'quiet_from'   => $hour,
			'quiet_to'     => $hour,
			'days_off'     => array(
				'type'        => 'array',
				'maxItems'    => 7,
				'uniqueItems' => true,
				'items'       => array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 6,
				),
			),
			'has_summary'  => array( 'type' => 'boolean' ),
			'summary_hour' => $hour,
		);
	}

	/**
	 * What a person has chosen.
	 *
	 * @param WP_User $user Person.
	 * @return array<string, mixed>
	 */
	public function describe( WP_User $user ): array {
		$permissions = $this->policy->get_permissions( $user );
		$types       = array();
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			if ( '' !== $type->get_permission() && ! isset( $permissions[ $type->get_permission() ] ) ) {
				continue;
			}
			$types[] = array(
				'type'        => $type->get_key(),
				'label'       => $type->get_label(),
				'is_required' => $type->is_required(),
			) + $this->preferences->get_channels( $user->ID, $type );
		}
		return array(
			'types'    => $types,
			'schedule' => get_object_vars( $this->preferences->get_schedule( $user->ID ) ),
			'push_key' => $this->key->get_public(),
		);
	}
}
