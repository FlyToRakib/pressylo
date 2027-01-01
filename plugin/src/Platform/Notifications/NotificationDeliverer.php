<?php
/**
 * Sends messages by push and email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Core\Installation;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Auth\UserSession;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Push\PushSender;
use Pressylo\Platform\Push\PushSubscriptionRepository;
use Throwable;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes what is due, looks once more who may see it, and sends it.
 */
final class NotificationDeliverer {

	private const PORTION         = 100;
	private const RETRY_SECONDS   = 5 * MINUTE_IN_SECONDS;
	private const PUSH_IS_OLD     = HOUR_IN_SECONDS;
	private const MOST_IN_SUMMARY = 30;

	/**
	 * What is needed.
	 *
	 * @param NotificationRepository     $notifications The messages.
	 * @param NotificationWriter         $writer        Finds the words.
	 * @param ExtensionRegistries        $registries    All types.
	 * @param PushSubscriptionRepository $devices       Devices of people.
	 * @param PushSender                 $push          Sends to a device.
	 * @param Mailer                     $mailer        Sends emails.
	 * @param UserSessionRepository      $sessions      Sessions that are not over.
	 * @param NewsroomAddress            $address       Address of a page.
	 * @param Installation               $installation  Knows whether this is a copy.
	 * @param ErrorReporter              $errors        Writes errors down.
	 */
	public function __construct(
		private readonly NotificationRepository $notifications,
		private readonly NotificationWriter $writer,
		private readonly ExtensionRegistries $registries,
		private readonly PushSubscriptionRepository $devices,
		private readonly PushSender $push,
		private readonly Mailer $mailer,
		private readonly UserSessionRepository $sessions,
		private readonly NewsroomAddress $address,
		private readonly Installation $installation,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Sends what is due.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left for now.
	 */
	public function deliver_due( callable $must_pause ): bool {
		do {
			$to_push  = $this->notifications->claim_due( Channel::Push, self::PORTION );
			$to_email = $this->notifications->claim_due( Channel::Email, self::PORTION );
			foreach ( $to_push as $notification ) {
				$this->deliver( array( $notification ), $this->push( ... ) );
			}
			foreach ( $this->group_by_person( $to_email ) as $group ) {
				$this->deliver( $group, $this->send_email( ... ) );
			}
			if ( ! $to_push && ! $to_email ) {
				return true;
			}
		} while ( ! $must_pause() );
		return false;
	}

	/**
	 * Messages of the same person go into one email. Those that cannot wait
	 * have their own.
	 *
	 * @param list<array<string, mixed>> $notifications Messages.
	 * @return array<string, non-empty-list<array<string, mixed>>>
	 */
	private function group_by_person( array $notifications ): array {
		$groups = array();
		foreach ( $notifications as $notification ) {
			$is_urgent = $this->registries->notification_types->find( $notification['type'] )?->is_urgent();
			$groups[ $notification['user_id'] . ( $is_urgent ? ":{$notification['id']}" : '' ) ][] = $notification;
		}
		return $groups;
	}

	/**
	 * Checks the person and the right, then sends in the person's language.
	 *
	 * @param non-empty-list<array<string, mixed>>                          $notifications Messages of one person.
	 * @param callable(WP_User, non-empty-list<array<string, mixed>>): void $send          The way.
	 */
	private function deliver( array $notifications, callable $send ): void {
		$user = get_userdata( $notifications[0]['user_id'] );
		if ( ! $user || AccountStatus::Active !== AccountStatus::get( $user->ID ) ) {
			return;
		}
		$actor   = Actor::for_user( $user->ID, Surface::System );
		$visible = array();
		foreach ( $notifications as $notification ) {
			$type = $this->registries->notification_types->find( $notification['type'] );
			if ( ! $type instanceof NotificationType || ! $type->may_see( $notification, $actor ) ) {
				$this->notifications->close_one( $notification['id'] );
			} else {
				$visible[] = $notification;
			}
		}
		if ( ! $visible ) {
			return;
		}
		$is_switched = switch_to_user_locale( $user->ID );
		try {
			$send( $user, $visible );
		} catch ( Throwable $error ) {
			$this->errors->report( $error, 'notification' );
		} finally {
			if ( $is_switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Sends one message to all devices of a person.
	 *
	 * @param WP_User                              $user          Person.
	 * @param non-empty-list<array<string, mixed>> $notifications One message.
	 */
	private function push( WP_User $user, array $notifications ): void {
		if ( ! $this->installation->is_original_site() ) {
			return;
		}
		$notification = $notifications[0];
		$type         = $this->registries->notification_types->find( $notification['type'] );
		$devices      = $this->devices->get_for_staff( $user->ID, array_values( array_map( static fn( UserSession $session ): string => $session->id, $this->sessions->get_all( $user->ID ) ) ) );
		if ( ! $devices || ! $type ) {
			return;
		}
		$words    = $type->is_public( $notification['content'] ) ? $this->writer->write( $notification, NotificationWriter::APP, $user->display_name ) : array(
			'title' => $type->get_label(),
			'text'  => '',
		);
		$payload  = $words + array(
			'tag'       => '' === $notification['group_key'] ? "notification-{$notification['id']}" : $notification['group_key'],
			'language'  => str_replace( '_', '-', determine_locale() ),
			'direction' => is_rtl() ? 'rtl' : 'ltr',
			'url'       => $this->find_url( $notification['path'] ),
		);
		$has_sent = false;
		$failure  = null;
		foreach ( $devices as $device ) {
			try {
				$has_sent = $this->push->send( $device, $payload, $type->is_urgent() ) || $has_sent;
			} catch ( Throwable $error ) {
				$failure = $error;
			}
		}
		if ( ! $failure || $has_sent ) {
			return;
		}
		if ( time() - (int) strtotime( "{$notification['created_at']} UTC" ) < self::PUSH_IS_OLD ) {
			$this->notifications->push_again( $notification['id'], time() + self::RETRY_SECONDS );
		} else {
			$this->errors->report( $failure, 'push' );
		}
	}

	/**
	 * Sends one or more messages in one email.
	 *
	 * @param WP_User                              $user          Person.
	 * @param non-empty-list<array<string, mixed>> $notifications Messages.
	 */
	private function send_email( WP_User $user, array $notifications ): void {
		$first = $notifications[0];
		$words = array_map( fn( array $notification ): array => $this->writer->write( $notification, NotificationWriter::EMAIL, $user->display_name ), $notifications );
		$count = count( $words );
		if ( 1 === $count ) {
			$this->mailer->queue(
				new EmailMessage(
					$user->user_email,
					$first['type'],
					determine_locale(),
					$words[0]['title'],
					self::split( $words[0]['text'] ),
					self::is_on_website( $first['path'] ) ? __( 'Open the website', 'pressylo' ) : __( 'Open the Newsroom', 'pressylo' ),
					$this->find_url( $first['path'] ),
					user_id: $user->ID,
					record_type: $first['record_type'],
					record_id: $first['record_id']
				)
			);
			return;
		}
		$is_reader = array() === array_filter( $notifications, static fn( array $notification ): bool => ! self::is_on_website( $notification['path'] ) );
		$titles    = array_column( array_slice( $words, 0, self::MOST_IN_SUMMARY ), 'title' );
		if ( $count > self::MOST_IN_SUMMARY ) {
			/* translators: %s: number of messages. */
			$titles[] = sprintf( _n( 'And %s more.', 'And %s more.', $count - self::MOST_IN_SUMMARY, 'pressylo' ), number_format_i18n( $count - self::MOST_IN_SUMMARY ) );
		}
		$this->mailer->queue(
			new EmailMessage(
				$user->user_email,
				'notification_summary',
				determine_locale(),
				/* translators: %s: number of messages. */
				sprintf( _n( '%s message for you', '%s messages for you', $count, 'pressylo' ), number_format_i18n( $count ) ),
				$titles,
				$is_reader ? __( 'Open the website', 'pressylo' ) : __( 'Open the Newsroom', 'pressylo' ),
				$is_reader ? $first['path'] : $this->address->get_url( 'notifications' ),
				user_id: $user->ID
			)
		);
	}

	/**
	 * Whether a message leads to the website and not to the Newsroom.
	 *
	 * @param string $path Where it leads.
	 */
	private static function is_on_website( string $path ): bool {
		return str_contains( $path, '://' );
	}

	/**
	 * Full address.
	 *
	 * @param string $path Where it leads.
	 */
	private function find_url( string $path ): string {
		return self::is_on_website( $path ) ? $path : $this->address->get_url( $path );
	}

	/**
	 * Paragraphs of a text.
	 *
	 * @param string $text With empty lines between them.
	 * @return list<string>
	 */
	private static function split( string $text ): array {
		return array_values( array_filter( array_map( trim( ... ), explode( "\n\n", (string) preg_replace( '/\n\s*\n/', "\n\n", $text ) ) ) ) );
	}
}
