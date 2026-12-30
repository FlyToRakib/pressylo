<?php
/**
 * How far a job is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The work of a portion and the new position are saved together. So each
 * portion counts exactly once, wherever the server stops.
 */
final class JobProgress {

	/**
	 * Memory that is left for the last portion.
	 */
	private const MOST_MEMORY = 0.75;

	/**
	 * Whether the job said that nothing is left.
	 *
	 * @var bool
	 */
	private bool $is_finished = false;

	/**
	 * State of a running job.
	 *
	 * @param Database             $database   The database.
	 * @param JobRepository        $jobs       Saves the position.
	 * @param int                  $job_id     Which job.
	 * @param string               $claim      Proof that this process still owns the job.
	 * @param array<string, mixed> $position   Where to go on. Empty at the beginning.
	 * @param int                  $done_count Things that are done.
	 * @param float                $ends_at    When this turn is over.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly JobRepository $jobs,
		private readonly int $job_id,
		private readonly string $claim,
		private array $position,
		private int $done_count,
		private readonly float $ends_at,
	) {
	}

	/**
	 * Where to go on.
	 *
	 * @return array<string, mixed> Empty at the beginning.
	 */
	public function get_position(): array {
		return $this->position;
	}

	/**
	 * Tells how much there is to do, for the bar in the app.
	 *
	 * @param int $total_count Things to do.
	 */
	public function set_total( int $total_count ): void {
		$this->jobs->save_total( $this->job_id, $total_count );
	}

	/**
	 * Does one portion.
	 *
	 * @param callable(): array{0: array<string, mixed>, 1: int} $work Returns the new position and how many things were done.
	 */
	public function save_portion( callable $work ): void {
		list( $this->position, $this->done_count ) = $this->database->run_transaction(
			function () use ( $work ): array {
				list( $position, $count ) = $work();
				$done_count               = $this->done_count + $count;
				$this->jobs->save_position( $this->job_id, $this->claim, $position, $done_count );
				return array( $position, $done_count );
			}
		);
	}

	/**
	 * Whether the job must stop for now.
	 */
	public function must_pause(): bool {
		$memory_limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		return microtime( true ) >= $this->ends_at || ( $memory_limit > 0 && memory_get_usage( true ) > $memory_limit * self::MOST_MEMORY );
	}

	/**
	 * Nothing is left to do.
	 */
	public function finish(): void {
		$this->is_finished = true;
	}

	/**
	 * Whether nothing is left to do.
	 */
	public function is_finished(): bool {
		return $this->is_finished;
	}
}
