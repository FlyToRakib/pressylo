<?php
/**
 * How much room for ads there is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use DateTimeImmutable;
use DateTimeZone;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Compares what is sold with what a place usually brings.
 */
final class AdRooms {

	/**
	 * Days that show how often a place is usually seen.
	 */
	private const DAYS_COUNTED = 28;

	/**
	 * What is needed.
	 *
	 * @param AdStatRepository $stats Views of the last weeks.
	 */
	public function __construct( private readonly AdStatRepository $stats ) {
	}

	/**
	 * Days of a booking inside a period, as the newspaper counts them.
	 *
	 * @param array<string, mixed> $booking Of CampaignSlotRepository::find_bookings().
	 * @param string               $from    First day.
	 * @param string               $until   Last day.
	 * @return array{0: string, 1: string}
	 */
	public static function find_days( array $booking, string $from, string $until ): array {
		$first = self::get_day( $booking['starts_at'] );
		$last  = null === $booking['ends_at'] ? $until : self::get_day( $booking['ends_at'], -1 );
		return array( max( $from, $first ), min( $until, max( $first, $last ) ) );
	}

	/**
	 * Every place with its usual views and the days on which too much is sold.
	 *
	 * @param array<string, array<string, mixed>> $slots    Of AdSlots::get_all().
	 * @param list<array<string, mixed>>          $bookings Of CampaignSlotRepository::find_bookings().
	 * @param string                              $from     First day.
	 * @param string                              $until    Last day.
	 * @return list<array{slot_key: string, usual_views: int|null, overbooked_days: list<string>}>
	 */
	public function find( array $slots, array $bookings, string $from, string $until ): array {
		$today  = current_time( 'Y-m-d' );
		$usual  = $this->stats->get_usual_views( self::shift( $today, -self::DAYS_COUNTED ), self::shift( $today, -1 ) );
		$places = array_count_values( array_column( $bookings, 'id' ) );
		$rooms  = array();
		foreach ( $slots as $key => $slot ) {
			$days = array();
			foreach ( $bookings as $booking ) {
				if ( $booking['slot_key'] !== $key ) {
					continue;
				}
				list( $first, $last ) = self::find_days( $booking, $from, $until );
				$views                = self::get_daily_views( $booking, $places[ $booking['id'] ], $today );
				for ( $day = $first; $day <= $last; $day = self::shift( $day, 1 ) ) {
					$days[ $day ]['views'] = ( $days[ $day ]['views'] ?? 0 ) + $views;

					$days[ $day ]['advertisers'][ $booking['advertiser_id'] ] = true;
				}
			}
			ksort( $days );
			$most    = $usual[ $key ] ?? null;
			$rooms[] = array(
				'slot_key'        => (string) $key,
				'usual_views'     => $most,
				'overbooked_days' => array_keys(
					array_filter(
						$days,
						static fn( array $day, string $name ): bool => ( $slot['is_exclusive'] && count( $day['advertisers'] ) > 1 ) || ( null !== $most && $name >= $today && $day['views'] > $most ),
						ARRAY_FILTER_USE_BOTH
					)
				),
			);
		}
		return $rooms;
	}

	/**
	 * Views that a campaign still needs each day in one of its places.
	 *
	 * @param array<string, mixed> $booking The booking.
	 * @param int                  $places  Number of its places.
	 * @param string               $today   The day of today.
	 */
	private static function get_daily_views( array $booking, int $places, string $today ): int {
		$open = $booking['impression_goal'] - $booking['delivered_impressions'];
		if ( ! $booking['impression_goal'] || $open <= 0 || null === $booking['ends_at'] ) {
			return 0;
		}
		$first = max( $today, self::get_day( $booking['starts_at'] ) );
		$last  = max( $first, self::get_day( $booking['ends_at'], -1 ) );
		$days  = 1 + (int) ( new DateTimeImmutable( $first ) )->diff( new DateTimeImmutable( $last ) )->days;
		return (int) ceil( $open / $days / $places );
	}

	/**
	 * Day of a moment in the time of the newspaper.
	 *
	 * @param string $moment  In UTC.
	 * @param int    $seconds Added before. An end at midnight belongs to the day before.
	 */
	private static function get_day( string $moment, int $seconds = 0 ): string {
		return ( new DateTimeImmutable( $moment, new DateTimeZone( 'UTC' ) ) )->modify( "{$seconds} seconds" )->setTimezone( wp_timezone() )->format( 'Y-m-d' );
	}

	/**
	 * A day some days later or earlier.
	 *
	 * @param string $day  The day.
	 * @param int    $days How many.
	 */
	private static function shift( string $day, int $days ): string {
		return ( new DateTimeImmutable( $day ) )->modify( "{$days} days" )->format( 'Y-m-d' );
	}
}
