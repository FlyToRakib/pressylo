<?php
/**
 * Work of each minute, hour and day.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Errors\ErrorReporter;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One wake-up for each interval. Each task runs on its own, so one that fails
 * never stops the others.
 */
final class RecurringJobs {

	public const HOOKS = array(
		'minute' => 'pressylo_run_minute_jobs',
		'hour'   => 'pressylo_run_hourly_jobs',
		'day'    => 'pressylo_run_daily_jobs',
	);

	private const SECONDS = array(
		'minute' => MINUTE_IN_SECONDS,
		'hour'   => HOUR_IN_SECONDS,
		'day'    => DAY_IN_SECONDS,
	);

	private const LAST_RUN_OPTION = 'pressylo_last_job_runs';

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All tasks.
	 * @param ErrorReporter       $errors     Remembers errors.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Makes sure that the wake-ups exist.
	 */
	public static function schedule(): void {
		foreach ( self::HOOKS as $interval => $hook ) {
			if ( ! as_has_scheduled_action( $hook, array(), JobRunner::GROUP ) ) {
				as_schedule_recurring_action( 'day' === $interval ? self::get_next_night() : time(), self::SECONDS[ $interval ], $hook, array(), JobRunner::GROUP, true );
			}
		}
	}

	/**
	 * Three o'clock in the night of the newspaper.
	 */
	private static function get_next_night(): int {
		$night = date_create_immutable( 'tomorrow 03:00', wp_timezone() );
		return $night ? $night->getTimestamp() : time();
	}

	/**
	 * Runs all tasks of an interval.
	 *
	 * @param string $interval minute, hour or day.
	 */
	public function run( string $interval ): void {
		foreach ( $this->registries->recurring_tasks->get_all() as $task ) {
			if ( $task->interval !== $interval ) {
				continue;
			}
			try {
				( $task->run )();
			} catch ( Throwable $error ) {
				$this->errors->report( $error, $task->key );
			}
		}
		update_option( self::LAST_RUN_OPTION, array( $interval => time() ) + $this->get_last_runs(), false );
	}

	/**
	 * Runs the intervals whose time has come. For the command line.
	 */
	public function run_due(): void {
		$last_runs = $this->get_last_runs();
		foreach ( self::SECONDS as $interval => $seconds ) {
			if ( time() - ( $last_runs[ $interval ] ?? 0 ) >= $seconds ) {
				$this->run( $interval );
			}
		}
	}

	/**
	 * When the jobs ran last. On a new website: since when they wait.
	 */
	public function get_last_sign(): int {
		$last_run = $this->get_last_runs()['minute'] ?? 0;
		if ( $last_run > 0 ) {
			return $last_run;
		}
		$waiting_since = as_next_scheduled_action( self::HOOKS['minute'], array(), JobRunner::GROUP );
		// True: it runs at this moment.
		return true === $waiting_since ? time() : (int) $waiting_since;
	}

	/**
	 * When each interval ran last.
	 *
	 * @return array<string, int>
	 */
	public function get_last_runs(): array {
		$last_runs = get_option( self::LAST_RUN_OPTION, array() );
		return is_array( $last_runs ) ? $last_runs : array();
	}
}
