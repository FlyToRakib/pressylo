<?php
/**
 * Shows my notifications.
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
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first. Similar unread ones become one line.
 */
final class ListNotifications extends OwnAccountAction {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param NotificationRepository $notifications The messages.
	 * @param NotificationWriter     $writer        Finds the words.
	 * @param ExtensionRegistries    $registries    All types.
	 */
	public function __construct(
		private readonly NotificationRepository $notifications,
		private readonly NotificationWriter $writer,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return self::describe(
			'platform.list_notifications',
			__( 'Show my notifications', 'pressylo' ),
			__( 'Lists what happened, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			array(
				'is_unread_only' => InputFields::flag(),
				'cursor'         => InputFields::text( 20 ),
			),
			array(
				'items'       => InputFields::describe_list(
					array(
						'ids'        => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
						'type'       => $text,
						'title'      => $text,
						'text'       => $text,
						'path'       => $text,
						'is_read'    => array( 'type' => 'boolean' ),
						'created_at' => $text,
					)
				),
				'next_cursor' => array( 'type' => array( 'string', 'null' ) ),
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Which ones.
	 * @param ActionContext        $context Who is asking.
	 * @return array{items: list<array<string, mixed>>, next_cursor: string|null}
	 */
	public function run( array $input, ActionContext $context ): array {
		$user  = self::get_user( $context );
		$rows  = $this->notifications->get_for( $user->ID, $input['is_unread_only'], (int) $input['cursor'], self::PAGE_SIZE );
		$items = array();
		foreach ( $rows as $row ) {
			$type = $this->registries->notification_types->find( $row['type'] );
			if ( $type instanceof NotificationType && ! $type->may_see( $row, $context->actor ) ) {
				$this->notifications->close_one( $row['id'] );
				continue;
			}
			$is_read = null !== $row['read_at'];
			$key     = '' === $row['group_key'] || $is_read ? "id:{$row['id']}" : "group:{$row['group_key']}";
			if ( isset( $items[ $key ] ) ) {
				$items[ $key ]['ids'][] = $row['id'];
				continue;
			}
			$items[ $key ] = array(
				'ids'        => array( $row['id'] ),
				'type'       => $row['type'],
				'path'       => $row['path'],
				'is_read'    => $is_read,
				'created_at' => $row['created_at'],
			) + $this->writer->write( $row, NotificationWriter::APP, $user->display_name );
		}
		return array(
			'items'       => array_values( $items ),
			'next_cursor' => count( $rows ) < self::PAGE_SIZE ? null : (string) $rows[ self::PAGE_SIZE - 1 ]['id'],
		);
	}
}
