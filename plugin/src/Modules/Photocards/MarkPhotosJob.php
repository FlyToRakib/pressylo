<?php
/**
 * Puts the watermark on own photos, or takes it away.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A few photos, or all of them after the watermark was changed.
 */
final class MarkPhotosJob extends BackgroundJob {

	public const KEY = 'photocards.mark_photos';

	/**
	 * What is needed.
	 *
	 * @param MarkedPhotos           $photos  Changes one photo.
	 * @param MediaDetailsRepository $details Finds own photos.
	 */
	public function __construct(
		private readonly MarkedPhotos $photos,
		private readonly MediaDetailsRepository $details,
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
		return __( 'Watermark on own photos', 'pressylo' );
	}

	/**
	 * Goes through the photos.
	 *
	 * @param array<string, mixed> $arguments "attachment_ids", or nothing for all.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		while ( ! $progress->must_pause() ) {
			$after = (int) ( $progress->get_position()['after_id'] ?? 0 );
			$id    = isset( $arguments['attachment_ids'] )
				? min( array( PHP_INT_MAX, ...array_filter( $arguments['attachment_ids'], static fn( int $id ): bool => $id > $after ) ) )
				: $this->details->find_own_or_marked( MediaLicence::Own->value, MarkedPhotos::META, $after );
			if ( ! $id || PHP_INT_MAX === $id ) {
				$progress->finish();
				return;
			}
			$this->photos->renew( $id );
			$progress->save_portion( static fn(): array => array( array( 'after_id' => $id ), 1 ) );
		}
	}
}
