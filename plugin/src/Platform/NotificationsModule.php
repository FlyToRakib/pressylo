<?php
/**
 * Notifications: bell, push and email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\AccountLocked;
use Pressylo\Platform\Accounts\NewDeviceUsed;
use Pressylo\Platform\Accounts\RoleChanged;
use Pressylo\Platform\Accounts\SecurityChanged;
use Pressylo\Platform\Accounts\WorkHandedOver;
use Pressylo\Platform\Audit\ManyExports;
use Pressylo\Platform\Audit\RetentionShortened;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Health\ProblemWatch;
use Pressylo\Platform\Health\ServiceNeedsHelp;
use Pressylo\Platform\Notifications\DeliverNotificationsJob;
use Pressylo\Platform\Notifications\DoneWork;
use Pressylo\Platform\Notifications\GetNotificationPreferences;
use Pressylo\Platform\Notifications\ListMessageTemplates;
use Pressylo\Platform\Notifications\ListNotifications;
use Pressylo\Platform\Notifications\ListNotificationTypes;
use Pressylo\Platform\Notifications\MarkNotificationsRead;
use Pressylo\Platform\Notifications\NotificationDeliverer;
use Pressylo\Platform\Notifications\NotificationPreferenceRepository;
use Pressylo\Platform\Notifications\NotificationRepository;
use Pressylo\Platform\Notifications\NotificationSettings;
use Pressylo\Platform\Notifications\NotificationTables;
use Pressylo\Platform\Notifications\Notifier;
use Pressylo\Platform\Notifications\PreviewMessageTemplate;
use Pressylo\Platform\Notifications\UpdateMessageTemplate;
use Pressylo\Platform\Notifications\UpdateNotificationPreferences;
use Pressylo\Platform\Push\AddStaffDevice;
use Pressylo\Platform\Push\PushSubscriptionRepository;
use Pressylo\Platform\Push\RemoveStaffDevice;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One system for everything that people must know.
 */
final class NotificationsModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'notifications';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Notifications', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return NotificationTables::get_migrations();
	}

	/**
	 * Connects it with WordPress. Nothing is made before WordPress asks.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( Events::ALL, static fn( string $name, array $payload, Actor $actor ) => $container->get( Notifier::class )->on_event( $name, $payload, $actor ), 10, 3 );
		add_filter(
			'pressylo_newsroom_counters',
			static fn( array $counters, Actor $actor ): array => array( 'notifications' => $container->get( NotificationRepository::class )->count_unread( $actor->user_id ) ) + $counters,
			10,
			2
		);
		add_action(
			'deleted_user',
			static function ( int $user_id ) use ( $container ): void {
				$container->get( NotificationRepository::class )->forget_user( $user_id );
				$container->get( NotificationPreferenceRepository::class )->forget_user( $user_id );
				$container->get( PushSubscriptionRepository::class )->forget_user( $user_id );
			}
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->settings_sections->add( new SettingsSection( NotificationSettings::SECTION, __( 'Notifications', 'pressylo' ), 'notifications', 'manage_settings', NotificationSettings::get_schema() ) );
		$registries->notification_types->add( new SecurityChanged(), new NewDeviceUsed(), new RoleChanged(), new WorkHandedOver() );
		$registries->notification_types->add( $container->get( AccountLocked::class ), $container->get( ServiceNeedsHelp::class ), $container->get( ManyExports::class ), $container->get( RetentionShortened::class ) );
		$registries->background_jobs->add( $container->get( DeliverNotificationsJob::class ) );
		$registries->recurring_tasks->add(
			new RecurringTask(
				'notifications.deliver_due',
				__( 'Send notifications', 'pressylo' ),
				'notifications',
				'minute',
				static function () use ( $container ): void {
					$container->get( DoneWork::class )->close();
					$ends_at = microtime( true ) + 15;
					$container->get( NotificationDeliverer::class )->deliver_due( static fn(): bool => microtime( true ) >= $ends_at );
				}
			),
			new RecurringTask( 'notifications.watch_problems', __( 'Look for problems', 'pressylo' ), 'notifications', 'hour', static fn() => $container->get( ProblemWatch::class )->look() )
		);
		$registries->encrypted_tables->add( new EncryptedTable( 'push_subscriptions', __( 'Push messages', 'pressylo' ), 'notifications', array( 'keys_encrypted' => PushSubscriptionRepository::PURPOSE ) ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'notifications.notifications',
				__( 'Notifications', 'pressylo' ),
				'notifications',
				90,
				static fn( string $before ): int => $container->get( NotificationRepository::class )->count_older( $before ),
				static fn( string $before, int $limit ): int => $container->get( NotificationRepository::class )->delete_older( $before, $limit ),
				7
			)
		);
		$registries->actions->add_classes(
			$container,
			ListNotifications::class,
			MarkNotificationsRead::class,
			GetNotificationPreferences::class,
			UpdateNotificationPreferences::class,
			AddStaffDevice::class,
			RemoveStaffDevice::class,
			ListMessageTemplates::class,
			ListNotificationTypes::class,
			UpdateMessageTemplate::class,
			PreviewMessageTemplate::class
		);
	}
}
