<?php
/**
 * What is on at first, and quiet hours.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings of the section "notifications". Each person can choose differently.
 */
final class NotificationSettings {

	public const SECTION = 'notifications';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Where they are kept.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Fields of the section.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$hour = static fn( int $standard ): array => array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 23,
			'default' => $standard,
		);
		$name = array(
			'type'      => 'string',
			'maxLength' => 100,
		);
		return array(
			'type'       => 'object',
			'properties' => array(
				'quiet_from'     => $hour( 22 ),
				'quiet_to'       => $hour( 7 ),
				'summary_hour'   => $hour( 8 ),
				'start_channels' => array(
					'type'     => 'array',
					'maxItems' => 500,
					'default'  => array(),
					'items'    => array(
						'type'       => 'object',
						'properties' => array(
							'role'     => $name,
							'type'     => $name,
							'channels' => array(
								'type'        => 'array',
								'uniqueItems' => true,
								'items'       => array(
									'type' => 'string',
									'enum' => array_column( Channel::cases(), 'value' ),
								),
							),
						),
						'required'   => array( 'role', 'type', 'channels' ),
					),
				),
			),
		);
	}

	/**
	 * Times that everybody has at first.
	 */
	public function get_schedule(): DeliverySchedule {
		$values = $this->settings->get( self::SECTION );
		return new DeliverySchedule( (int) $values['quiet_from'], (int) $values['quiet_to'], array(), false, (int) $values['summary_hour'] );
	}

	/**
	 * Channels that the publication has chosen for a role.
	 *
	 * @param string $role Key of the role.
	 * @param string $type Key of the type.
	 * @return list<string>|null Null when it has not chosen.
	 */
	public function get_start_channels( string $role, string $type ): ?array {
		foreach ( (array) $this->settings->get( self::SECTION )['start_channels'] as $choice ) {
			if ( $choice['role'] === $role && $choice['type'] === $type ) {
				return $choice['channels'];
			}
		}
		return null;
	}
}
