<?php
/**
 * Gives light files to older images.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One after the other, so the server always has room for its readers.
 */
final class OptimizeImagesJob extends BackgroundJob {

	public const KEY = 'image_optimization.optimize_images';

	/**
	 * An image that stopped the server so often is left as it is.
	 */
	private const MOST_TRIES = 2;

	/**
	 * What is needed.
	 *
	 * @param ImageWork     $work   Where it is.
	 * @param ExistingImage $image  Optimizes one.
	 * @param ErrorReporter $errors Remembers errors.
	 */
	public function __construct(
		private readonly ImageWork $work,
		private readonly ExistingImage $image,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Optimize existing images', 'pressylo' );
	}

	/**
	 * Goes through the images, the newest first.
	 *
	 * @param array<string, mixed> $arguments "run", the number of the start.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$run = (int) $arguments['run'];
		while ( ! $progress->must_pause() ) {
			if ( ! $this->work->is_running( $run ) ) {
				$progress->finish();
				return;
			}
			$id = $this->work->find_next();
			if ( ! $id ) {
				$this->work->finish( $run );
				$progress->finish();
				return;
			}
			$result = ImageResult::Ready;
			if ( ! $this->image->is_ready( $id ) ) {
				// Noted before, because nothing can be noted when the server stops in the middle.
				$tries = $this->work->add_try();
				$progress->save_portion( static fn(): array => array( array( 'tried' => array( $id, $tries ) ), 0 ) );
				$result = $tries < self::MOST_TRIES ? $this->optimize( $id ) : ImageResult::Skipped;
			}
			$progress->save_portion(
				function () use ( $id, $result ): array {
					$this->work->add_result( $id, $result );
					return array( array( 'image_id' => $id ), 1 );
				}
			);
		}
	}

	/**
	 * It has failed for good. A person can start it again.
	 *
	 * @param array<string, mixed> $arguments As above.
	 */
	public function give_up( array $arguments ): void {
		if ( $this->work->is_running( (int) $arguments['run'] ) ) {
			$this->work->pause();
		}
	}

	/**
	 * Optimizes one image. A broken one does not stop the others.
	 *
	 * @param int $id The image.
	 */
	private function optimize( int $id ): ImageResult {
		try {
			return $this->image->optimize( $id );
		} catch ( Throwable $error ) {
			$this->errors->report( $error, self::KEY );
			return ImageResult::Skipped;
		}
	}
}
