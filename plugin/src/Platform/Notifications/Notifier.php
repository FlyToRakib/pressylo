<?php
/**
 * Tells people what happened.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use DateTimeImmutable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Jobs\JobRunner;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listens to all events. Nobody else writes to the table of messages.
 */
final class Notifier {

	/**
	 * Somebody who was active a moment ago sees the bell. A push follows only
	 * when it is still unread then.
	 */
	private const PRESENT_SECONDS = 4 * MINUTE_IN_SECONDS;
	private const PUSH_DELAY      = 2 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries              $registries    All types.
	 * @param NotificationRepository           $notifications The messages.
	 * @param NotificationPreferenceRepository $preferences   What people want.
	 * @param Policy                           $policy        Who may see it.
	 * @param UserSessionRepository            $sessions      Who is here now.
	 * @param JobRunner                        $jobs          The background.
	 * @param ErrorReporter                    $errors        Writes errors down.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationRepository $notifications,
		private readonly NotificationPreferenceRepository $preferences,
		private readonly Policy $policy,
		private readonly UserSessionRepository $sessions,
		private readonly JobRunner $jobs,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Something happened, and it is saved.
	 *
	 * @param string               $event   Its name.
	 * @param array<string, mixed> $payload What happened.
	 * @param Actor                $actor   Who did it.
	 */
	public function on_event( string $event, array $payload, Actor $actor ): void {
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			if ( $type->get_event() !== $event ) {
				continue;
			}
			try {
				$this->tell( $type, $payload, $actor );
			} catch ( Throwable $error ) {
				// Whatever happened stays, also when nobody could be told.
				$this->errors->report( $error, "notification {$type->get_key()}" );
			}
		}
	}

	/**
	 * Adds a message for everybody who must know.
	 *
	 * @param NotificationType     $type    Its type.
	 * @param array<string, mixed> $payload What happened.
	 * @param Actor                $actor   Who did it.
	 */
	private function tell( NotificationType $type, array $payload, Actor $actor ): void {
		$notification = $type->describe( $payload );
		if ( ! $notification ) {
			return;
		}
		$now    = new DateTimeImmutable( 'now', wp_timezone() );
		$is_due = false;
		foreach ( array_unique( $type->get_recipients( $payload ) ) as $user_id ) {
			// Nobody has to be told what they did themselves, except for the security of the account.
			if ( ! get_userdata( $user_id ) || ( $user_id === $actor->user_id && ! $type->is_required() ) ) {
				continue;
			}
			if ( '' !== $type->get_permission() && ! $this->policy->can( Actor::for_user( $user_id, Surface::System ), $type->get_permission() ) ) {
				continue;
			}
			$channels = $this->preferences->get_channels( $user_id, $type );
			$times    = $this->find_times( $type, $user_id, $now );
			$this->notifications->add(
				$user_id,
				$type->get_key(),
				$notification,
				$channels[ Channel::Push->value ] ? $times[0] : null,
				$channels[ Channel::Email->value ] ? $times[1] : null
			);
			$is_due = $is_due || min( $times ) <= time();
		}
		if ( $is_due ) {
			// All others are found by the task of each minute.
			$this->jobs->add( DeliverNotificationsJob::KEY, array(), 0, JobRunner::PRIORITY_URGENT );
		}
	}

	/**
	 * When push and email are sent.
	 *
	 * @param NotificationType  $type    Type.
	 * @param int               $user_id Person.
	 * @param DateTimeImmutable $now     Now.
	 * @return array{int, int}
	 */
	private function find_times( NotificationType $type, int $user_id, DateTimeImmutable $now ): array {
		if ( $type->is_required() ) {
			return array( $now->getTimestamp(), $now->getTimestamp() );
		}
		$delay = $this->is_present( $user_id ) ? self::PUSH_DELAY : 0;
		if ( $type->is_urgent() ) {
			return array( $now->getTimestamp() + $delay, $now->getTimestamp() + DeliverySchedule::EMAIL_DELAY );
		}
		$schedule = $this->preferences->get_schedule( $user_id );
		return array( $schedule->find_push_time( $now ) + $delay, $schedule->find_email_time( $now ) );
	}

	/**
	 * Whether a person was active a moment ago.
	 *
	 * @param int $user_id Person.
	 */
	private function is_present( int $user_id ): bool {
		foreach ( $this->sessions->get_all( $user_id ) as $session ) {
			if ( time() - $session->last_active_at < self::PRESENT_SECONDS ) {
				return true;
			}
		}
		return false;
	}
}
