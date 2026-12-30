<?php
/**
 * Tables of notifications and push.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Push\PushSubscriptionRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All tables of this module.
 */
final class NotificationTables {

	/**
	 * Steps from nothing to now.
	 *
	 * @return Migration[]
	 */
	public static function get_migrations(): array {
		return array(
			new Migration(
				'notifications_0001',
				array(
					'notifications'            => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				type varchar(100) NOT NULL,
				event_key varchar(100) NOT NULL,
				record_type varchar(60) NOT NULL,
				record_id bigint(20) unsigned NOT NULL,
				content longtext NOT NULL,
				path varchar(190) NOT NULL,
				group_key varchar(100) NOT NULL,
				push_after bigint(20) unsigned DEFAULT NULL,
				email_after bigint(20) unsigned DEFAULT NULL,
				read_at datetime DEFAULT NULL,
				closed_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY user_event (user_id,event_key),
				KEY user_read (user_id,read_at,id),
				KEY record (record_type,record_id),
				KEY push_after (push_after),
				KEY email_after (email_after),
				KEY created_at (created_at)',
					'notification_preferences' => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				type varchar(100) NOT NULL,
				channel varchar(20) NOT NULL,
				is_on tinyint(1) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY user_type_channel (user_id,type,channel)',
					'message_templates'        => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				type varchar(100) NOT NULL,
				channel varchar(20) NOT NULL,
				language varchar(20) NOT NULL,
				subject varchar(190) NOT NULL,
				body text NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY type_channel_language (type,channel,language)',
					'push_subscriptions'       => PushSubscriptionRepository::get_table_definition(),
				)
			),
		);
	}
}
