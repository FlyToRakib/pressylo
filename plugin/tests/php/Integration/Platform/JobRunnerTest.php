<?php
/**
 * Work in the background.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\RecurringJobs;
use Pressylo\Tests\Integration\IntegrationTestCase;
use Pressylo\Tests\Integration\Sample\SampleJob;

/**
 * Portions, pauses, failures and wake-ups.
 */
final class JobRunnerTest extends IntegrationTestCase {

	/**
	 * State of the only job.
	 */
	private static function read_job(): array {
		return self::read_rows( 'background_jobs' )[0];
	}

	/**
	 * Lets the waiting time of a job pass.
	 */
	private static function let_time_pass(): void {
		$database = self::get( Database::class );
		$database->execute( 'UPDATE %i SET run_after = %s', array( $database->get_table( 'background_jobs' ), gmdate( 'Y-m-d H:i:s', time() - 1 ) ) );
	}

	public function test_a_job_goes_on_where_it_stopped(): void {
		$runner = self::get( JobRunner::class );
		$id     = $runner->add( 'sample.add_notes', array( 'count' => 6 ) );
		self::assertNotFalse( as_next_scheduled_action( JobRunner::HOOK, array( $id ), JobRunner::GROUP ) );
		$runner->run( $id, 0.0 );
		self::assertSame( array( 'waiting', '2' ), array( self::read_job()['status'], self::read_job()['done_count'] ) );
		self::let_time_pass();
		$runner->run( $id );
		self::assertSame( array( 'finished', '6' ), array( self::read_job()['status'], self::read_job()['done_count'] ) );
		self::assertCount( 6, self::read_rows( 'sample_notes' ) );
		$runner->run( $id );
		self::assertCount( 6, self::read_rows( 'sample_notes' ), 'A finished job does not begin again.' );
	}

	public function test_a_job_is_given_up_after_five_failures(): void {
		$runner = self::get( JobRunner::class );
		$before = SampleJob::$given_up;
		$id     = $runner->add(
			'sample.add_notes',
			array(
				'count'    => 4,
				'fails_at' => 4,
			)
		);
		for ( $try = 1; $try <= 6; $try++ ) {
			$runner->run( $id );
			self::let_time_pass();
		}
		$job = self::read_job();
		self::assertSame( array( 'failed', '5' ), array( $job['status'], $job['attempt_count'] ) );
		self::assertNotSame( '', $job['error_reference'] );
		self::assertSame( $before + 1, SampleJob::$given_up );
		self::assertCount( 2, self::read_rows( 'sample_notes' ), 'The first portion is saved once, the second never.' );

		$this->sign_in();
		$failed = $this->run_action( 'platform.get_health' )['jobs'];
		self::assertSame( array( $id ), array_column( $failed, 'id' ) );
		self::get( Database::class )->execute( 'UPDATE %i SET arguments = %s', array( self::get( Database::class )->get_table( 'background_jobs' ), '{"count":4}' ) );
		$this->run_action( 'platform.restart_job', array( 'job_id' => $id ) );
		self::assertSame( array( 'waiting', '0' ), array( self::read_job()['status'], self::read_job()['attempt_count'] ) );
		$runner->run( $id );
		self::assertSame( 'finished', self::read_job()['status'] );
		self::assertCount( 4, self::read_rows( 'sample_notes' ), 'It goes on where it stopped.' );
		self::assertSame( 'not_found', $this->run_refused( 'platform.restart_job', array( 'job_id' => $id ) )->error_code );
	}

	public function test_a_job_of_a_stopped_server_is_taken_over(): void {
		$runner = self::get( JobRunner::class );
		$runner->add( 'sample.add_notes', array( 'count' => 2 ) );
		$database = self::get( Database::class );
		$database->execute( "UPDATE %i SET status = 'running', claim = 'gone', claimed_until = %s", array( $database->get_table( 'background_jobs' ), gmdate( 'Y-m-d H:i:s', time() - 10 ) ) );
		self::assertGreaterThan( 0, $runner->run_due( 5 ) );
		self::assertSame( 'finished', self::read_job()['status'] );
	}

	public function test_nothing_starts_when_the_change_was_undone(): void {
		try {
			self::get( Database::class )->run_transaction(
				static function (): void {
					self::get( JobRunner::class )->add( 'sample.add_notes', array( 'count' => 2 ) );
					throw new \RuntimeException( 'Stop.' );
				}
			);
		} catch ( \RuntimeException ) {
			self::assertSame( array(), self::read_rows( 'background_jobs' ) );
		}
	}

	public function test_wake_ups_exist_for_each_interval(): void {
		RecurringJobs::schedule();
		foreach ( RecurringJobs::HOOKS as $hook ) {
			self::assertNotFalse( as_next_scheduled_action( $hook, array(), JobRunner::GROUP ), $hook );
		}
	}
}
