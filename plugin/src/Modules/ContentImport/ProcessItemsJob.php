<?php
/**
 * Works on what came in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One item after the other, so limits are exact.
 */
final class ProcessItemsJob extends BackgroundJob {

	public const KEY = 'content_import.process_items';

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $items     What came in.
	 * @param ItemProcessor          $processor Makes articles.
	 * @param ErrorReporter          $errors    Remembers unexpected errors.
	 */
	public function __construct(
		private readonly ImportedItemRepository $items,
		private readonly ItemProcessor $processor,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Make articles from imports', 'pressylo' );
	}

	/**
	 * Works.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$item = $this->items->take_next();
		while ( $item ) {
			try {
				$this->processor->process( $item );
			} catch ( Throwable $error ) {
				$this->give_up( $item['id'], $error );
			}
			if ( $progress->must_pause() ) {
				return;
			}
			$item = $this->items->take_next();
		}
		$progress->finish();
	}

	/**
	 * One broken item does not hold up the others.
	 *
	 * @param int       $id    The item.
	 * @param Throwable $error What happened.
	 */
	private function give_up( int $id, Throwable $error ): void {
		$reference = $this->errors->report( $error, self::KEY );
		$item      = $this->items->find( $id, AccessScope::everything() );
		if ( $item && 'working' === $item['status'] ) {
			/* translators: %s: reference number of the error. */
			$reason = sprintf( __( 'Something went wrong. Reference: %s', 'pressylo' ), $reference );
			$this->items->update(
				$id,
				array(
					'status'      => 'waiting',
					'wait_reason' => $reason,
				),
				$item['lock_version']
			);
		}
	}
}
