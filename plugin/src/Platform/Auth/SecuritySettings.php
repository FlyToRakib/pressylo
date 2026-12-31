<?php
/**
 * Rules for sessions, passwords and the second step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the newspaper has decided about safe sign-in.
 */
final class SecuritySettings {

	public const SECTION = 'security';

	/**
	 * Whoever may do one of these needs a second step at first.
	 */
	private const IMPORTANT_PERMISSIONS = array( 'publish_articles', 'publish_breaking_news', 'manage_people', 'manage_roles', 'manage_settings', 'manage_ad_money', 'manage_ad_networks', 'manage_api', 'export_data' );

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Saved values.
	 * @param Policy             $policy   Who may do what.
	 */
	public function __construct(
		private readonly SettingsRepository $settings,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Whether a person must have a second step.
	 *
	 * @param WP_User $user A user.
	 */
	public function needs_second_step( WP_User $user ): bool {
		return match ( $this->settings->get( self::SECTION )['second_step_for'] ) {
			'nobody'    => false,
			'all_staff' => $this->policy->is_staff( $user ),
			default     => array() !== array_intersect_key( $this->policy->get_permissions( $user ), array_flip( self::IMPORTANT_PERMISSIONS ) ),
		};
	}

	/**
	 * How long a session may last.
	 *
	 * @param bool $is_remembered The person asked to stay signed in.
	 * @return int Seconds.
	 */
	public function get_session_seconds( bool $is_remembered ): int {
		$settings = $this->settings->get( self::SECTION );
		return $is_remembered ? $settings['remember_days'] * DAY_IN_SECONDS : $settings['session_hours'] * HOUR_IN_SECONDS;
	}

	/**
	 * After which time without a request a session ends.
	 *
	 * @return int Seconds, 0 for never.
	 */
	public function get_idle_seconds(): int {
		return $this->settings->get( self::SECTION )['idle_hours'] * HOUR_IN_SECONDS;
	}

	/**
	 * Fewest characters of a password.
	 */
	public function get_password_length(): int {
		return $this->settings->get( self::SECTION )['password_length'];
	}

	/**
	 * Whether this person works in the Newsroom only. An administrator never
	 * loses wp-admin.
	 *
	 * @param WP_User $user A user.
	 */
	public function is_only_for_newsroom( WP_User $user ): bool {
		return $this->settings->get( self::SECTION )['only_newsroom'] && ! user_can( $user, 'manage_options' ) && $this->policy->is_staff( $user );
	}

	/**
	 * Schema of the section.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'second_step_for' => InputFields::choice( array( 'important', 'all_staff', 'nobody' ) ) + array( 'default' => 'important' ),
				'session_hours'   => self::describe_number( 1, 72, 12 ),
				'remember_days'   => self::describe_number( 1, 90, 14 ),
				'idle_hours'      => self::describe_number( 0, 720, 72 ),
				'password_length' => self::describe_number( 8, 64, 12 ),
				'only_newsroom'   => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
		);
	}

	/**
	 * Schema of a number.
	 *
	 * @param int $least    Smallest.
	 * @param int $most     Largest.
	 * @param int $standard When nothing was chosen.
	 * @return array<string, mixed>
	 */
	private static function describe_number( int $least, int $most, int $standard ): array {
		return array(
			'type'    => 'integer',
			'minimum' => $least,
			'maximum' => $most,
			'default' => $standard,
		);
	}
}
