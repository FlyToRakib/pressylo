<?php
/**
 * The date below the name of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

use DateTimeImmutable;
use IntlDateFormatter;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Today and tomorrow, so a page that is kept over midnight can show the right
 * one. A second calendar stands beside it when the publication wants it.
 */
final class DateLine {

	private const BANGLA_DIGITS = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );

	/**
	 * Months of the calendar of Bangladesh, with the day on which each begins.
	 */
	private const BANGLA_MONTHS = array(
		array( 'বৈশাখ', 4, 14 ),
		array( 'জ্যৈষ্ঠ', 5, 15 ),
		array( 'আষাঢ়', 6, 15 ),
		array( 'শ্রাবণ', 7, 16 ),
		array( 'ভাদ্র', 8, 16 ),
		array( 'আশ্বিন', 9, 16 ),
		array( 'কার্তিক', 10, 17 ),
		array( 'অগ্রহায়ণ', 11, 16 ),
		array( 'পৌষ', 12, 16 ),
		array( 'মাঘ', 1, 15 ),
		array( 'ফাল্গুন', 2, 14 ),
		array( 'চৈত্র', 3, 15 ),
	);

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Which calendar is wanted.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Both days.
	 *
	 * @return array{today: array{date: string, label: string, second_label: string}, tomorrow: array{date: string, label: string, second_label: string}}
	 */
	public function get(): array {
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		return array(
			'today'    => $this->describe( $now ),
			'tomorrow' => $this->describe( $now->modify( '+1 day' ) ),
		);
	}

	/**
	 * One day.
	 *
	 * @param DateTimeImmutable $day The day.
	 * @return array{date: string, label: string, second_label: string}
	 */
	private function describe( DateTimeImmutable $day ): array {
		$settings = $this->settings->get( Publication::SECTION );
		return array(
			'date'         => $day->format( 'Y-m-d' ),
			/* translators: How the date below the name of the newspaper is written. See https://www.php.net/date. */
			'label'        => self::write_digits( (string) wp_date( __( 'l, j F Y', 'pressylo' ), $day->getTimestamp() ) ),
			'second_label' => match ( $settings['second_calendar'] ) {
				'bangla' => self::write_bangla_date( $day ),
				'hijri'  => self::write_hijri_date( $day->modify( (int) $settings['hijri_shift'] . ' days' ) ),
				default  => '',
			},
		);
	}

	/**
	 * Digits as the language of the site writes them.
	 *
	 * @param string $text A date.
	 */
	private static function write_digits( string $text ): string {
		return str_starts_with( determine_locale(), 'bn' ) ? strtr( $text, self::BANGLA_DIGITS ) : $text;
	}

	/**
	 * The date in Bangladesh since the reform of 2019: 31 days until Ashwin,
	 * then 30, and Falgun 29 or 30.
	 *
	 * @param DateTimeImmutable $day The day.
	 */
	public static function write_bangla_date( DateTimeImmutable $day ): string {
		$place = (int) $day->format( 'n' ) * 100 + (int) $day->format( 'j' );
		$month = null;
		$begin = $day;
		foreach ( self::BANGLA_MONTHS as list( $name, $first_month, $first_day ) ) {
			$start = $day->setDate( (int) $day->format( 'Y' ), $first_month, $first_day );
			if ( $first_month * 100 + $first_day <= $place && ( null === $month || $start > $begin ) ) {
				$month = $name;
				$begin = $start;
			}
		}
		if ( null === $month ) {
			// The first days of January belong to the month that began in December.
			$month = 'পৌষ';
			$begin = $day->setDate( (int) $day->format( 'Y' ) - 1, 12, 16 );
		}
		$number = (int) $begin->diff( $day )->days + 1;
		$year   = (int) $day->format( 'Y' ) - ( $place >= 414 ? 593 : 594 );
		return strtr( "{$number} {$month} {$year}", self::BANGLA_DIGITS );
	}

	/**
	 * The Islamic date. PHP needs its part for languages for it.
	 *
	 * @param DateTimeImmutable $day The day.
	 */
	private static function write_hijri_date( DateTimeImmutable $day ): string {
		if ( ! class_exists( IntlDateFormatter::class ) ) {
			return '';
		}
		$format = new IntlDateFormatter( determine_locale() . '@calendar=islamic-umalqura', IntlDateFormatter::LONG, IntlDateFormatter::NONE, $day->getTimezone(), IntlDateFormatter::TRADITIONAL );
		$date   = $format->format( $day );
		return is_string( $date ) ? $date : '';
	}
}
