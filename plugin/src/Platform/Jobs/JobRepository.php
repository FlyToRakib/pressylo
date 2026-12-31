<?php
/**
 * All jobs with their state.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use Pressylo\Platform\Data\Repository;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * This table decides what has to be done. Action Scheduler only wakes the
 * jobs, so nothing is lost when its queue is emptied.
 */
final class JobRepository extends Repository {

	/**
	 * Tries before a job is given up.
	 */
	public const MOST_ATTEMPTS = 5;

	/**
	 * Time after which a silent job counts as stopped.
	 */
	private const CLAIM_SECONDS = 300;

	/**
	 * Seconds to wait after each failed try.
	 */
	private const WAIT_SECONDS = array( 60, 300, 1800, 7200 );

	/**
	 * Takes a job for this process.
	 *
	 * @param int $id Its id.
	 * @return array{0: array<string, mixed>, 1: string}|null The job and the proof of ownership. Null when somebody else has it or it is not its time.
	 */
	public function claim( int $id ): ?array {
		$claim   = bin2hex( random_bytes( 8 ) );
		$now     = self::get_moment();
		$table   = $this->get_full_table_name();
		$claimed = $this->database->execute(
			// A job that is still "running" after its time was stopped by the server. That counts as a failed try.
			"UPDATE %i SET attempt_count = attempt_count + IF( status = 'running', 1, 0 ), status = 'running', claim = %s, claimed_until = %s, updated_at = %s
			WHERE id = %d AND ( ( status = 'waiting' AND run_after <= %s ) OR ( status = 'running' AND claimed_until < %s ) )",
			array( $table, $claim, self::get_moment( self::CLAIM_SECONDS ), $now, $id, $now, $now )
		);
		$row = 1 === $claimed ? $this->database->select_row( 'SELECT * FROM %i WHERE id = %d', array( $table, $id ) ) : null;
		return $row ? array( $this->convert_row( $row ), $claim ) : null;
	}

	/**
	 * Jobs whose time has come, most urgent first.
	 *
	 * @param int $limit Most jobs.
	 * @return list<int> Their ids.
	 */
	public function find_due( int $limit ): array {
		$table = $this->get_full_table_name();
		$rows  = $this->database->select_rows(
			"( SELECT id, priority FROM %i WHERE status = 'waiting' AND run_after <= %s ORDER BY run_after LIMIT %d )
			UNION ALL ( SELECT id, priority FROM %i WHERE status = 'running' AND claimed_until < %s LIMIT %d )
			ORDER BY priority, id LIMIT %d",
			array( $table, self::get_moment(), $limit * 10, $table, self::get_moment(), $limit, $limit )
		);
		return array_map( intval( ... ), array_column( $rows, 'id' ) );
	}

	/**
	 * Saves the position after a portion, and shows that the job is alive.
	 *
	 * @param int                  $id         Its id.
	 * @param string               $claim      Proof of ownership.
	 * @param array<string, mixed> $position   Where to go on.
	 * @param int                  $done_count Things that are done.
	 * @throws RuntimeException When another process has taken the job. Then this portion must not count.
	 */
	public function save_position( int $id, string $claim, array $position, int $done_count ): void {
		$saved = $this->database->execute(
			// The changing number makes sure that the row counts as changed.
			'UPDATE %i SET position = %s, done_count = %d, attempt_count = 0, claimed_until = %s, portion_count = portion_count + 1 WHERE id = %d AND claim = %s',
			array( $this->get_full_table_name(), (string) wp_json_encode( $position ), $done_count, self::get_moment( self::CLAIM_SECONDS ), $id, $claim )
		);
		if ( 1 !== $saved ) {
			throw new RuntimeException( 'Another process has taken this job.' );
		}
	}

	/**
	 * Saves how much there is to do.
	 *
	 * @param int $id          Its id.
	 * @param int $total_count Things to do.
	 */
	public function save_total( int $id, int $total_count ): void {
		$this->database->update( $this->get_table_name(), array( 'total_count' => $total_count ), 'id = %d', array( $id ) );
	}

	/**
	 * Ends a turn: the job is finished, or goes on later.
	 *
	 * @param int    $id          Its id.
	 * @param string $claim       Proof of ownership.
	 * @param bool   $is_finished Whether nothing is left.
	 */
	public function release( int $id, string $claim, bool $is_finished ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'     => $is_finished ? 'finished' : 'waiting',
				'claim'      => '',
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			'id = %d AND claim = %s',
			array( $id, $claim )
		);
	}

	/**
	 * Ends a turn that could not begin. It does not count as a failed try.
	 *
	 * @param int    $id        Its id.
	 * @param string $claim     Proof of ownership.
	 * @param int    $run_after When to look again.
	 */
	public function pause( int $id, string $claim, int $run_after ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'    => 'waiting',
				'claim'     => '',
				'run_after' => gmdate( 'Y-m-d H:i:s', $run_after ),
			),
			'id = %d AND claim = %s',
			array( $id, $claim )
		);
	}

	/**
	 * Ends a turn that failed.
	 *
	 * @param int    $id              Its id.
	 * @param string $claim           Proof of ownership.
	 * @param int    $attempt_count   Failed tries, this one included.
	 * @param string $error_reference Number of the error.
	 * @return int|null When to try again. Null when it is given up.
	 */
	public function release_failed( int $id, string $claim, int $attempt_count, string $error_reference ): ?int {
		$run_after = $attempt_count < self::MOST_ATTEMPTS ? time() + self::WAIT_SECONDS[ $attempt_count - 1 ] : null;
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'          => null === $run_after ? 'failed' : 'waiting',
				'claim'           => '',
				'attempt_count'   => $attempt_count,
				'error_reference' => $error_reference,
				'run_after'       => gmdate( 'Y-m-d H:i:s', $run_after ?? time() ),
				'updated_at'      => gmdate( 'Y-m-d H:i:s' ),
			),
			'id = %d AND claim = %s',
			array( $id, $claim )
		);
		return $run_after;
	}

	/**
	 * Removes jobs that were finished long ago. Failed ones stay.
	 */
	public function delete_old(): void {
		$this->database->execute( "DELETE FROM %i WHERE status = 'finished' AND updated_at < %s", array( $this->get_full_table_name(), self::get_moment( -MONTH_IN_SECONDS ) ) );
	}

	/**
	 * Lets a job that was given up begin again, where it stopped.
	 *
	 * @param int $id Its id.
	 * @return bool False when it was not given up.
	 */
	public function restart( int $id ): bool {
		return 1 === $this->database->execute( "UPDATE %i SET status = 'waiting', attempt_count = 0, run_after = %s, updated_at = %s WHERE id = %d AND status = 'failed'", array( $this->get_full_table_name(), self::get_moment(), self::get_moment(), $id ) );
	}

	/**
	 * The newest jobs that were given up.
	 *
	 * @param int $limit Most jobs.
	 * @return list<array<string, mixed>>
	 */
	public function find_failed( int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT * FROM %i WHERE status = 'failed' ORDER BY id DESC LIMIT %d", array( $this->get_full_table_name(), $limit ) ) );
	}

	/**
	 * How many jobs were given up.
	 */
	public function count_failed(): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE status = %s', array( $this->get_full_table_name(), 'failed' ) );
	}

	/**
	 * A moment as the database stores it.
	 *
	 * @param int $seconds From now on.
	 */
	private static function get_moment( int $seconds = 0 ): string {
		return gmdate( 'Y-m-d H:i:s', time() + $seconds );
	}

	/**
	 * Whether a job of a kind waits and may begin now.
	 *
	 * @param string $job_type Kind of job.
	 */
	public function is_due( string $job_type ): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i WHERE status = %s AND job_type = %s AND run_after <= %s LIMIT 1', array( $this->get_full_table_name(), 'waiting', $job_type, self::get_moment() ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'background_jobs';
	}

	/**
	 * Its columns.
	 *
	 * @return array<string, string>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'job_type'        => 'text',
			'arguments'       => 'json',
			'position'        => 'json',
			'done_count'      => 'int',
			'total_count'     => 'int',
			'portion_count'   => 'int',
			'status'          => 'text',
			'priority'        => 'int',
			'attempt_count'   => 'int',
			'run_after'       => 'text',
			'claim'           => 'text',
			'claimed_until'   => 'text',
			'error_reference' => 'text',
			'created_at'      => 'text',
			'created_by'      => 'int',
			'updated_at'      => 'text',
		);
	}

	/**
	 * Its filters.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'   => 'status',
			'job_type' => 'job_type',
		);
	}
}
