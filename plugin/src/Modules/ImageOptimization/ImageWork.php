<?php
/**
 * How far the work on older images is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A person starts and pauses it. That decision and the numbers of the job are
 * stored apart, so the job never writes over a pause. The newest images come
 * first, because readers see them most.
 */
final class ImageWork {

	private const DECISION = 'pressylo_image_work';
	private const NUMBERS  = 'pressylo_image_work_numbers';

	private const AT_FIRST = array(
		'before_id'       => PHP_INT_MAX,
		'try_count'       => 0,
		'total_count'     => 0,
		'checked_count'   => 0,
		'optimized_count' => 0,
		'skipped_count'   => 0,
	);

	/**
	 * What is needed.
	 *
	 * @param Database  $database Finds images.
	 * @param JobRunner $jobs     Works in the background.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'state'           => InputFields::choice( array( 'new', 'running', 'paused', 'finished' ) ),
			'is_possible'     => InputFields::flag(),
			'total_count'     => array( 'type' => 'integer' ),
			'checked_count'   => array( 'type' => 'integer' ),
			'optimized_count' => array( 'type' => 'integer' ),
			'skipped_count'   => array( 'type' => 'integer' ),
		);
	}

	/**
	 * What people see.
	 *
	 * @return array{state: string, is_possible: bool, total_count: int, checked_count: int, optimized_count: int, skipped_count: int}
	 */
	public function describe(): array {
		$numbers = $this->get_numbers();
		$state   = $this->read_decision()['state'];
		return array(
			'state'           => $state,
			'is_possible'     => ImageConverter::can_write(),
			'total_count'     => 'new' === $state ? $this->count_images() : $numbers['total_count'],
			'checked_count'   => $numbers['checked_count'],
			'optimized_count' => $numbers['optimized_count'],
			'skipped_count'   => $numbers['skipped_count'],
		);
	}

	/**
	 * Begins, or goes on after a pause.
	 *
	 * @param int $user_id Who wants it.
	 */
	public function start( int $user_id ): void {
		$decision = $this->read_decision();
		if ( 'running' === $decision['state'] ) {
			return;
		}
		if ( 'paused' !== $decision['state'] ) {
			$this->save_numbers( array( 'total_count' => $this->count_images() ) + self::AT_FIRST );
		}
		// An earlier job can still be busy with its last image. It sees the new number and ends.
		$run = $decision['run'] + 1;
		$this->save_decision( $run, 'running' );
		$this->jobs->add( OptimizeImagesJob::KEY, array( 'run' => $run ), $user_id, JobRunner::PRIORITY_BULK );
	}

	/**
	 * Stops after the image that is made now.
	 */
	public function pause(): void {
		$decision = $this->read_decision();
		if ( 'running' === $decision['state'] ) {
			$this->save_decision( $decision['run'], 'paused' );
		}
	}

	/**
	 * Everything is done.
	 *
	 * @param int $run Number of the start that the job belongs to.
	 */
	public function finish( int $run ): void {
		if ( $this->is_running( $run ) ) {
			$this->save_decision( $run, 'finished' );
		}
	}

	/**
	 * Whether a job may go on.
	 *
	 * @param int $run Number of the start that it belongs to.
	 */
	public function is_running( int $run ): bool {
		return array(
			'run'   => $run,
			'state' => 'running',
		) === $this->read_decision();
	}

	/**
	 * Where the job is, and what it has done.
	 *
	 * @return array{before_id: int, try_count: int, total_count: int, checked_count: int, optimized_count: int, skipped_count: int}
	 */
	public function get_numbers(): array {
		$saved = self::read_option( self::NUMBERS );
		return array_map( intval( ... ), array_intersect_key( $saved, self::AT_FIRST ) + self::AT_FIRST );
	}

	/**
	 * Remembers that the work on the next image begins.
	 *
	 * @return int How often it has begun already.
	 */
	public function add_try(): int {
		$numbers = $this->get_numbers();
		$this->save_numbers( array( 'try_count' => $numbers['try_count'] + 1 ) + $numbers );
		return $numbers['try_count'];
	}

	/**
	 * Counts an image.
	 *
	 * @param int         $id     The image.
	 * @param ImageResult $result What came of it.
	 */
	public function add_result( int $id, ImageResult $result ): void {
		$numbers = $this->get_numbers();
		$this->save_numbers(
			array(
				'before_id'       => $id,
				'try_count'       => 0,
				'checked_count'   => $numbers['checked_count'] + 1,
				'optimized_count' => $numbers['optimized_count'] + ( ImageResult::Optimized === $result ? 1 : 0 ),
				'skipped_count'   => $numbers['skipped_count'] + ( ImageResult::Skipped === $result ? 1 : 0 ),
			) + $numbers
		);
	}

	/**
	 * The next image, or 0 at the end.
	 */
	public function find_next(): int {
		global $wpdb;
		return (int) $this->database->select_value( "SELECT ID FROM %i WHERE post_type = 'attachment' AND post_mime_type IN ( %s, %s ) AND ID < %d ORDER BY ID DESC LIMIT 1", array( $wpdb->posts, ...ImageConverter::HEAVY, $this->get_numbers()['before_id'] ) );
	}

	/**
	 * How many images there are.
	 */
	private function count_images(): int {
		global $wpdb;
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE post_type = 'attachment' AND post_mime_type IN ( %s, %s )", array( $wpdb->posts, ...ImageConverter::HEAVY ) );
	}

	/**
	 * What a person has decided.
	 *
	 * @return array{run: int, state: string}
	 */
	private function read_decision(): array {
		$saved = self::read_option( self::DECISION );
		return array(
			'run'   => (int) ( $saved['run'] ?? 0 ),
			'state' => (string) ( $saved['state'] ?? 'new' ),
		);
	}

	/**
	 * Saves the decision.
	 *
	 * @param int    $run   Number of the start.
	 * @param string $state One of get_fields().
	 */
	private function save_decision( int $run, string $state ): void {
		update_option(
			self::DECISION,
			array(
				'run'   => $run,
				'state' => $state,
			),
			false
		);
	}

	/**
	 * Saves the numbers.
	 *
	 * @param array<string, int> $numbers All of them.
	 */
	private function save_numbers( array $numbers ): void {
		update_option( self::NUMBERS, $numbers, false );
	}

	/**
	 * Reads an option as it is now: another process may have changed it.
	 *
	 * @param string $name Its name.
	 * @return array<string, mixed>
	 */
	private static function read_option( string $name ): array {
		wp_cache_delete( $name, 'options' );
		$saved = get_option( $name, array() );
		return is_array( $saved ) ? $saved : array();
	}
}
