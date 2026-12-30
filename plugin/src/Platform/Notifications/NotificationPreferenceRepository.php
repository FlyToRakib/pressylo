<?php
/**
 * What each person wants to hear, and how.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what differs from the start value of the role is kept.
 */
final class NotificationPreferenceRepository {

	private const SCHEDULE_META = 'pressylo_notification_schedule';

	/**
	 * What is needed.
	 *
	 * @param Database                 $database The database.
	 * @param NotificationSettings     $settings Start values.
	 * @param RoleAssignmentRepository $roles    Roles of a person.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly NotificationSettings $settings,
		private readonly RoleAssignmentRepository $roles,
	) {
	}

	/**
	 * Channels that a person wants for a type.
	 *
	 * @param int              $user_id Person.
	 * @param NotificationType $type    Type.
	 * @return array<string, bool> By channel.
	 */
	public function get_channels( int $user_id, NotificationType $type ): array {
		$stored = array_column( $this->database->select_rows( 'SELECT channel, is_on FROM %i WHERE user_id = %d AND type = %s', array( $this->database->get_table( 'notification_preferences' ), $user_id, $type->get_key() ) ), 'is_on', 'channel' );
		$start  = $this->get_start_channels( $user_id, $type );
		$result = array();
		foreach ( Channel::cases() as $channel ) {
			$result[ $channel->value ] = $type->is_required() || (bool) ( $stored[ $channel->value ] ?? in_array( $channel->value, $start, true ) );
		}
		return $result;
	}

	/**
	 * Changes what a person wants.
	 *
	 * @param int              $user_id Person.
	 * @param NotificationType $type    Type.
	 * @param Channel          $channel Channel.
	 * @param bool             $is_on   Whether it is wanted.
	 */
	public function save_channel( int $user_id, NotificationType $type, Channel $channel, bool $is_on ): void {
		$table = $this->database->get_table( 'notification_preferences' );
		if ( in_array( $channel->value, $this->get_start_channels( $user_id, $type ), true ) === $is_on ) {
			$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND type = %s AND channel = %s', array( $table, $user_id, $type->get_key(), $channel->value ) );
			return;
		}
		$this->database->execute( 'INSERT INTO %i ( user_id, type, channel, is_on ) VALUES ( %d, %s, %s, %d ) ON DUPLICATE KEY UPDATE is_on = %d', array( $table, $user_id, $type->get_key(), $channel->value, (int) $is_on, (int) $is_on ) );
	}

	/**
	 * Quiet hours and days off of a person.
	 *
	 * @param int $user_id Person.
	 */
	public function get_schedule( int $user_id ): DeliverySchedule {
		$standard = $this->settings->get_schedule();
		$stored   = get_user_option( self::SCHEDULE_META, $user_id );
		return is_array( $stored ) ? new DeliverySchedule( ...array_intersect_key( $stored, get_object_vars( $standard ) ) + get_object_vars( $standard ) ) : $standard;
	}

	/**
	 * Changes quiet hours and days off of a person.
	 *
	 * @param int              $user_id  Person.
	 * @param DeliverySchedule $schedule New ones.
	 */
	public function save_schedule( int $user_id, DeliverySchedule $schedule ): void {
		update_user_option( $user_id, self::SCHEDULE_META, get_object_vars( $schedule ) );
	}

	/**
	 * Forgets a person whose account is deleted.
	 *
	 * @param int $user_id Account.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->database->get_table( 'notification_preferences' ), $user_id ) );
	}

	/**
	 * Channels that are on until the person chooses.
	 *
	 * @param int              $user_id Person.
	 * @param NotificationType $type    Type.
	 * @return list<string>
	 */
	private function get_start_channels( int $user_id, NotificationType $type ): array {
		$user   = get_userdata( $user_id );
		$chosen = array();
		foreach ( $user ? $this->roles->get_for( $user ) : array() as $assignment ) {
			$channels = $this->settings->get_start_channels( $assignment->role_key, $type->get_key() );
			if ( null !== $channels ) {
				$chosen[] = $channels;
			}
		}
		return $chosen ? array_values( array_unique( array_merge( ...$chosen ) ) ) : $type->get_start_channels();
	}
}
