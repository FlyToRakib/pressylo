<?php
/**
 * When a person wants to be told.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quiet hours, days off and the daily summary of one person.
 */
final readonly class DeliverySchedule {

	/**
	 * Seconds after which an unread message is also sent by email.
	 */
	public const EMAIL_DELAY = 15 * MINUTE_IN_SECONDS;

	/**
	 * The wishes.
	 *
	 * @param int       $quiet_from   Hour in which the quiet time begins.
	 * @param int       $quiet_to     Hour in which it ends. The same hour means none.
	 * @param list<int> $days_off     0 for Sunday to 6 for Saturday.
	 * @param bool      $has_summary  One email a day instead of single ones.
	 * @param int       $summary_hour Hour of that email.
	 */
	public function __construct(
		public int $quiet_from,
		public int $quiet_to,
		public array $days_off,
		public bool $has_summary,
		public int $summary_hour,
	) {
	}

	/**
	 * Unix time of the push message.
	 *
	 * @param DateTimeImmutable $now Now, in the time zone of the publication.
	 */
	public function find_push_time( DateTimeImmutable $now ): int {
		return $this->skip_quiet_time( $now )->getTimestamp();
	}

	/**
	 * Unix time of the email.
	 *
	 * @param DateTimeImmutable $now Now, in the time zone of the publication.
	 */
	public function find_email_time( DateTimeImmutable $now ): int {
		if ( ! $this->has_summary ) {
			return $this->skip_quiet_time( $now )->getTimestamp() + self::EMAIL_DELAY;
		}
		$time = $now->setTime( $this->summary_hour, 0 );
		if ( $time <= $now ) {
			$time = $time->modify( '+1 day' );
		}
		return $this->skip_days_off( $time )->getTimestamp();
	}

	/**
	 * The next moment that is not quiet.
	 *
	 * @param DateTimeImmutable $time From when.
	 */
	private function skip_quiet_time( DateTimeImmutable $time ): DateTimeImmutable {
		$next = $this->skip_days_off( $time );
		if ( ! $this->is_quiet( (int) $next->format( 'G' ) ) ) {
			return $next;
		}
		$end = $next->setTime( $this->quiet_to, 0 );
		return $this->skip_days_off( $end > $next ? $end : $next->modify( '+1 day' )->setTime( $this->quiet_to, 0 ), $this->quiet_to );
	}

	/**
	 * The next day that is not off.
	 *
	 * @param DateTimeImmutable $time From when.
	 * @param int               $hour Hour of that day at which it begins.
	 */
	private function skip_days_off( DateTimeImmutable $time, int $hour = 0 ): DateTimeImmutable {
		// With all days off there is no better day.
		for ( $days = 0; $days < 7; $days++ ) {
			if ( ! in_array( (int) $time->format( 'w' ), $this->days_off, true ) ) {
				break;
			}
			$time = $time->modify( '+1 day' )->setTime( max( $hour, $this->has_summary ? $this->summary_hour : 0 ), 0 );
		}
		return $time;
	}

	/**
	 * Whether an hour is quiet.
	 *
	 * @param int $hour 0 to 23.
	 */
	private function is_quiet( int $hour ): bool {
		return $this->quiet_from <= $this->quiet_to
			? $hour >= $this->quiet_from && $hour < $this->quiet_to
			: $hour >= $this->quiet_from || $hour < $this->quiet_to;
	}
}
