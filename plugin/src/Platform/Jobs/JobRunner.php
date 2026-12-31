<?php
/**
 * Starts and runs jobs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use InvalidArgumentException;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Errors\ErrorReporter;
use RuntimeException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A job runs for some seconds, saves its position and goes on in the next
 * turn, so no time limit of the server can stop it.
 */
final class JobRunner {

	public const HOOK  = 'pressylo_run_background_job';
	public const GROUP = 'pressylo';

	/**
	 * Order of the work. Smaller comes first.
	 */
	public const PRIORITY_URGENT = 1;
	public const PRIORITY_NORMAL = 10;
	public const PRIORITY_BULK   = 20;

	private const MOST_SECONDS = 20;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All kinds of jobs.
	 * @param JobRepository       $jobs       All jobs.
	 * @param Database            $database   Transactions.
	 * @param ErrorReporter       $errors     Remembers errors.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly JobRepository $jobs,
		private readonly Database $database,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Adds a job. Inside a transaction it starts only when that is saved.
	 *
	 * @param string               $job_type  Name of the job.
	 * @param array<string, mixed> $arguments What it is about. Ids, no personal data.
	 * @param int                  $user_id   Who started it.
	 * @param int                  $priority  One of the constants.
	 * @param int                  $run_after Not before this time.
	 * @return int Id of the job.
	 * @throws InvalidArgumentException When there is no such job.
	 */
	public function add( string $job_type, array $arguments, int $user_id = 0, int $priority = self::PRIORITY_NORMAL, int $run_after = 0 ): int {
		if ( ! $this->registries->background_jobs->find( $job_type ) ) {
			throw new InvalidArgumentException( esc_html( "There is no job \"{$job_type}\"." ) );
		}
		$run_after = max( $run_after, time() );
		$id        = $this->jobs->insert(
			array(
				'job_type'  => $job_type,
				'arguments' => $arguments,
				'position'  => array(),
				'status'    => 'waiting',
				'priority'  => $priority,
				'run_after' => gmdate( 'Y-m-d H:i:s', $run_after ),
			),
			$user_id
		);
		$this->database->after_commit( fn() => $this->wake( $id, $run_after, $priority ) );
		return $id;
	}

	/**
	 * Runs one turn of a job.
	 *
	 * @param int        $id      Its id.
	 * @param float|null $ends_at When the turn is over.
	 * @throws RuntimeException Never leaves this function: a failed job is tried again.
	 */
	public function run( int $id, ?float $ends_at = null ): void {
		$claimed = $this->jobs->claim( $id );
		if ( null === $claimed ) {
			return;
		}
		list( $job, $claim ) = $claimed;
		$progress            = new JobProgress( $this->database, $this->jobs, $id, $claim, $job['position'], $job['done_count'], $ends_at ?? microtime( true ) + self::get_turn_seconds() );
		try {
			if ( $job['attempt_count'] >= JobRepository::MOST_ATTEMPTS ) {
				throw new RuntimeException( 'The server has stopped this job several times.' );
			}
			$type = $this->registries->background_jobs->find( $job['job_type'] );
			if ( ! $type ) {
				// Its module is switched off. The work goes on when it is back.
				$this->jobs->pause( $id, $claim, time() + HOUR_IN_SECONDS );
				return;
			}
			$type->run( $job['arguments'], $progress );
			$this->jobs->release( $id, $claim, $progress->is_finished() );
			if ( ! $progress->is_finished() ) {
				$this->wake( $id, time(), $job['priority'] );
			}
		} catch ( Throwable $error ) {
			// A portion that was saved has reset the number of tries.
			$attempts  = $progress->get_position() === $job['position'] ? $job['attempt_count'] + 1 : 1;
			$run_after = $this->jobs->release_failed( $id, $claim, $attempts, $this->errors->report( $error, $job['job_type'] ) );
			if ( null !== $run_after ) {
				$this->wake( $id, $run_after, $job['priority'] );
				return;
			}
			$this->give_up( $job['job_type'], $job['arguments'] );
		}
	}

	/**
	 * Lets the job tell people that it has failed for good.
	 *
	 * @param string               $job_type  Name of the job.
	 * @param array<string, mixed> $arguments What it is about.
	 */
	private function give_up( string $job_type, array $arguments ): void {
		try {
			$this->registries->background_jobs->find( $job_type )?->give_up( $arguments );
		} catch ( Throwable $error ) {
			$this->errors->report( $error, $job_type );
		}
	}

	/**
	 * Runs every job whose time has come. Called each minute, so a job that
	 * nobody woke is found, and by the command for servers with a real cron.
	 *
	 * @param int $most_seconds How long.
	 * @return int How many turns were run.
	 */
	public function run_due( int $most_seconds ): int {
		$ends_at = microtime( true ) + $most_seconds;
		$count   = 0;
		do {
			$ids = $this->jobs->find_due( 10 );
			foreach ( $ids as $id ) {
				$this->run( $id, min( $ends_at, microtime( true ) + self::get_turn_seconds() ) );
				++$count;
				if ( microtime( true ) >= $ends_at ) {
					return $count;
				}
			}
		} while ( $ids );
		return $count;
	}

	/**
	 * Adds a job that does everything that waits in a list of its own. One
	 * that has not begun yet is enough, however many things are added.
	 *
	 * @param string $job_type Kind of job.
	 * @param int    $priority Small numbers run first.
	 */
	public function add_once( string $job_type, int $priority = self::PRIORITY_NORMAL ): void {
		if ( ! $this->jobs->is_due( $job_type ) ) {
			$this->add( $job_type, array(), 0, $priority );
		}
	}

	/**
	 * Runs a job when the present change is saved.
	 *
	 * @param int $id       Its id.
	 * @param int $priority Smaller comes first.
	 */
	public function wake_later( int $id, int $priority ): void {
		$this->database->after_commit( fn() => $this->wake( $id, time(), $priority ) );
	}

	/**
	 * Asks Action Scheduler to run the job. When it is not loaded, the next
	 * minute finds the job.
	 *
	 * @param int $id        Its id.
	 * @param int $run_after Not before this time.
	 * @param int $priority  Smaller comes first.
	 */
	public function wake( int $id, int $run_after, int $priority ): void {
		if ( class_exists( 'ActionScheduler', false ) && \ActionScheduler::is_initialized() ) {
			as_schedule_single_action( $run_after, self::HOOK, array( $id ), self::GROUP, false, $priority );
			// Somebody may be looking at the screen, so it does not wait for the next minute.
			if ( $run_after <= time() && 'cli' !== PHP_SAPI && ! wp_doing_ajax() ) {
				add_action( 'shutdown', array( self::class, 'start_now' ) );
			}
		}
	}

	/**
	 * Lets the site call itself, so waiting jobs run beside this request.
	 * Action Scheduler does it only for pages of the dashboard. It takes care
	 * that never more run at the same time than the server allows.
	 */
	public static function start_now(): void {
		( new \ActionScheduler_AsyncRequest_QueueRunner( \ActionScheduler::store() ) )->maybe_dispatch();
	}

	/**
	 * Length of a turn that fits the time limit of the server.
	 */
	private static function get_turn_seconds(): int {
		$limit = (int) ini_get( 'max_execution_time' );
		return $limit > 0 ? min( self::MOST_SECONDS, max( 2, intdiv( $limit, 2 ) ) ) : self::MOST_SECONDS;
	}
}
