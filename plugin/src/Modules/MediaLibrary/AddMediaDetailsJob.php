<?php
/**
 * Adds our details to files from before Pressylo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So the search also finds the pictures of the archive.
 */
final class AddMediaDetailsJob extends BackgroundJob {

	public const KEY = 'media_library.add_media_details';

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param MediaDetailsRepository $details Finds files without details.
	 * @param MediaItems             $items   Adds details.
	 */
	public function __construct(
		private readonly MediaDetailsRepository $details,
		private readonly MediaItems $items,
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
		return __( 'Prepare the media library', 'pressylo' );
	}

	/**
	 * Goes through all old files.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is about all files.
		while ( ! $progress->must_pause() ) {
			$ids = $this->details->find_without_details( (int) ( $progress->get_position()['after_id'] ?? 0 ), self::PORTION );
			if ( ! $ids ) {
				$progress->finish();
				return;
			}
			_prime_post_caches( $ids, false, true );
			$progress->save_portion(
				function () use ( $ids ): array {
					foreach ( $ids as $id ) {
						$this->items->add_details( $id );
						$metadata = wp_get_attachment_metadata( $id );
						$this->items->read_credit( $id, is_array( $metadata ) ? $metadata : array() );
					}
					return array( array( 'after_id' => max( $ids ) ), count( $ids ) );
				}
			);
		}
	}
}
