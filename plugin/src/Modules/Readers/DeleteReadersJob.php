<?php
/**
 * Background job: remove accounts of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those who want to leave, and those who never confirmed their address.
 */
final class DeleteReadersJob extends BackgroundJob {

	public const KEY = 'readers.delete_readers';

	/**
	 * What is needed.
	 *
	 * @param Readers $readers Their rules.
	 */
	public function __construct( private readonly Readers $readers ) {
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
		return __( 'Remove accounts of readers', 'pressylo' );
	}

	/**
	 * Removes them.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->readers->delete_waiting( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
