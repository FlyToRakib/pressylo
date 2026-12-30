<?php
/**
 * First and last day of a report.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same rules for all reports.
 */
final class ReportPeriod {

	private const MOST_DAYS = 400;

	/**
	 * Input fields.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_fields(): array {
		return array(
			'from'  => InputFields::day(),
			'until' => InputFields::day(),
		);
	}

	/**
	 * Refuses what makes no sense.
	 *
	 * @param array<string, mixed> $input With "from" and "until".
	 * @return array{0: string, 1: string}
	 * @throws ActionException When the days are in the wrong order or too far apart.
	 */
	public static function read( array $input ): array {
		$days = ( strtotime( $input['until'] ) - strtotime( $input['from'] ) ) / DAY_IN_SECONDS;
		if ( $days < 0 || $days > self::MOST_DAYS ) {
			throw ActionException::invalid_input( array( 'until' => esc_html__( 'Choose a last day after the first one, at most 400 days later.', 'pressylo' ) ) );
		}
		return array( $input['from'], $input['until'] );
	}
}
