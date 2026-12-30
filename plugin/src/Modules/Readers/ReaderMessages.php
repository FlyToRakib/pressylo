<?php
/**
 * What readers are told.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\Channel;
use Pressylo\Platform\Notifications\NotificationPreferenceRepository;
use Pressylo\Platform\Notifications\NotificationRepository;
use Pressylo\Platform\Notifications\NotificationWriter;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same messages as in the Newsroom, but only the kinds for readers.
 */
final class ReaderMessages {

	private const MOST = 50;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries              $registries    All kinds of messages.
	 * @param NotificationRepository           $notifications All messages.
	 * @param NotificationWriter               $writer        Writes the words.
	 * @param NotificationPreferenceRepository $preferences   What people have chosen.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationRepository $notifications,
		private readonly NotificationWriter $writer,
		private readonly NotificationPreferenceRepository $preferences,
	) {
	}

	/**
	 * Kinds that readers get.
	 *
	 * @return array<string, NotificationType>
	 */
	private function get_types(): array {
		return array_filter( $this->registries->notification_types->get_all(), static fn( NotificationType $type ): bool => $type->is_for_readers() );
	}

	/**
	 * Whether there can be any.
	 */
	public function has_any_type(): bool {
		return array() !== $this->get_types();
	}

	/**
	 * The newest messages. They count as read afterwards.
	 *
	 * @param WP_User $user A reader.
	 * @return list<array{title: string, text: string, url: string, created_at: string, is_new: bool}>
	 */
	public function read( WP_User $user ): array {
		$types = $this->get_types();
		$items = array();
		$new   = array();
		foreach ( $this->notifications->get_for( $user->ID, false, 0, self::MOST ) as $row ) {
			if ( ! isset( $types[ $row['type'] ] ) ) {
				continue;
			}
			if ( null === $row['read_at'] ) {
				$new[] = (int) $row['id'];
			}
			$words   = $this->writer->write( $row, NotificationWriter::APP, $user->display_name );
			$items[] = array(
				'title'      => $words['title'],
				'text'       => $words['text'],
				'url'        => (string) $row['path'],
				'created_at' => (string) $row['created_at'],
				'is_new'     => null === $row['read_at'],
			);
		}
		if ( $new ) {
			$this->notifications->mark_read( $user->ID, $new );
		}
		return $items;
	}

	/**
	 * How many are new, at most 50.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function count_new( int $user_id ): int {
		$types = $this->get_types();
		return $types ? count( array_filter( $this->notifications->get_for( $user_id, true, 0, self::MOST ), static fn( array $row ): bool => isset( $types[ $row['type'] ] ) ) ) : 0;
	}

	/**
	 * Whether they also come by email.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function has_email( int $user_id ): bool {
		foreach ( $this->get_types() as $type ) {
			if ( $this->preferences->get_channels( $user_id, $type )[ Channel::Email->value ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Saves whether they come by email.
	 *
	 * @param int  $user_id   WordPress user.
	 * @param bool $has_email Yes or no.
	 */
	public function choose_email( int $user_id, bool $has_email ): void {
		foreach ( $this->get_types() as $type ) {
			$this->preferences->save_channel( $user_id, $type, Channel::Email, $has_email );
		}
	}
}
