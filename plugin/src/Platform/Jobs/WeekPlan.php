<?php
/**
 * A plan like "every Monday at 7".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its times are those of the newspaper.
 */
final class WeekPlan {

	public const DAYS = array( 'every_day', 'weekdays', 'once_a_week' );

	/**
	 * What a person fills in.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return InputFields::describe(
			array(
				'days'    => array( 'default' => 'every_day' ) + InputFields::choice( self::DAYS ),
				'weekday' => array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 6,
					'default' => 1,
				),
				'time'    => array(
					'type'    => 'string',
					'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
					'default' => '07:00',
				),
			),
			array()
		);
	}

	/**
	 * Fills in what is missing.
	 *
	 * @param array<string, mixed> $plan What was saved.
	 * @return array<string, mixed>
	 */
	public static function complete( array $plan ): array {
		return $plan + array(
			'days'    => 'every_day',
			'weekday' => 1,
			'time'    => '07:00',
		);
	}

	/**
	 * When it runs next.
	 *
	 * @param array<string, mixed> $plan  "days", "weekday" and "time".
	 * @param DateTimeImmutable    $after Later than this, in the time of the newspaper.
	 * @return string In UTC.
	 */
	public static function find_next( array $plan, DateTimeImmutable $after ): string {
		list( $hour, $minute ) = array_map( intval( ... ), explode( ':', $plan['time'] ?? '07:00' ) );
		$days                  = $plan['days'] ?? 'every_day';
		$moment                = $after->setTime( $hour, $minute );
		for ( $day = 0; $day < 8; $day++ ) {
			$weekday  = (int) $moment->format( 'w' );
			$is_right = match ( $days ) {
				'weekdays'    => ! in_array( $weekday, self::get_weekend(), true ),
				'once_a_week' => (int) ( $plan['weekday'] ?? 1 ) === $weekday,
				default       => true,
			};
			if ( $is_right && $moment > $after ) {
				break;
			}
			$moment = $moment->modify( '+1 day' )->setTime( $hour, $minute );
		}
		return $moment->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Days without work. In Bangladesh the week begins on Sunday, and Friday is free.
	 *
	 * @return list<int>
	 */
	private static function get_weekend(): array {
		return in_array( (int) get_option( 'start_of_week' ), array( 0, 6 ), true ) && ! str_starts_with( get_locale(), 'en_' ) ? array( 5, 6 ) : array( 6, 0 );
	}
}
