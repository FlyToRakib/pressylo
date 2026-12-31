<?php
/**
 * Language, time zone and form of a date.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use DateTimeZone;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps them. Here they are shown and checked.
 */
final class RegionalSettings {

	private const DATES = array( 'j F Y', 'F j, Y', 'Y-m-d', 'd/m/Y', 'm/d/Y', 'd.m.Y' );
	private const TIMES = array( 'H:i', 'g:i a', 'g:i A' );

	/**
	 * Fields that can be changed.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'language'          => InputFields::choice( self::get_languages() ),
			'time_zone'         => InputFields::text( 60, 1 ),
			'date_format'       => InputFields::choice( self::get_date_formats() ),
			'time_format'       => InputFields::choice( self::get_time_formats() ),
			'first_day_of_week' => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 6,
			),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text  = array( 'type' => 'string' );
		$texts = array(
			'type'  => 'array',
			'items' => $text,
		);
		$forms = InputFields::describe_list(
			array(
				'value'   => $text,
				'example' => $text,
			)
		);
		return InputFields::describe(
			array(
				'language'          => $text,
				'time_zone'         => $text,
				'date_format'       => $text,
				'time_format'       => $text,
				'first_day_of_week' => array( 'type' => 'integer' ),
				'languages'         => $texts,
				'time_zones'        => $texts,
				'date_formats'      => $forms,
				'time_formats'      => $forms,
			)
		);
	}

	/**
	 * How it is now, with all choices.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe(): array {
		$write = static fn( string $format ): array => array(
			'value'   => $format,
			'example' => (string) wp_date( $format ),
		);
		return self::read() + array(
			'languages'    => self::get_languages(),
			// An old website can have a fixed distance to UTC, e.g. "+06:00".
			'time_zones'   => array_values( array_unique( array( wp_timezone_string(), ...DateTimeZone::listIdentifiers() ) ) ),
			'date_formats' => array_map( $write, self::get_date_formats() ),
			'time_formats' => array_map( $write, self::get_time_formats() ),
		);
	}

	/**
	 * The values.
	 *
	 * @return array{language: string, time_zone: string, date_format: string, time_format: string, first_day_of_week: int}
	 */
	public static function read(): array {
		return array(
			'language'          => get_locale(),
			'time_zone'         => wp_timezone_string(),
			'date_format'       => (string) get_option( 'date_format' ),
			'time_format'       => (string) get_option( 'time_format' ),
			'first_day_of_week' => (int) get_option( 'start_of_week', 1 ),
		);
	}

	/**
	 * Saves checked values.
	 *
	 * @param array<string, mixed> $changes Some of get_fields().
	 */
	public static function save( array $changes ): void {
		if ( isset( $changes['language'] ) ) {
			update_option( 'WPLANG', 'en_US' === $changes['language'] ? '' : $changes['language'] );
		}
		if ( isset( $changes['time_zone'] ) && wp_timezone_string() !== $changes['time_zone'] ) {
			update_option( 'timezone_string', $changes['time_zone'] );
		}
		foreach ( array(
			'date_format'       => 'date_format',
			'time_format'       => 'time_format',
			'first_day_of_week' => 'start_of_week',
		) as $field => $option ) {
			if ( isset( $changes[ $field ] ) ) {
				update_option( $option, $changes[ $field ] );
			}
		}
	}

	/**
	 * Languages that WordPress has.
	 *
	 * @return list<string>
	 */
	private static function get_languages(): array {
		return array_values( array_unique( array( 'en_US', get_locale(), ...get_available_languages() ) ) );
	}

	/**
	 * Forms of a date, with the one in use.
	 *
	 * @return list<string>
	 */
	private static function get_date_formats(): array {
		return array_values( array_unique( array( ...self::DATES, (string) get_option( 'date_format' ) ) ) );
	}

	/**
	 * Forms of a time, with the one in use.
	 *
	 * @return list<string>
	 */
	private static function get_time_formats(): array {
		return array_values( array_unique( array( ...self::TIMES, (string) get_option( 'time_format' ) ) ) );
	}
}
