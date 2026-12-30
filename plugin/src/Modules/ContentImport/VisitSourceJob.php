<?php
/**
 * Visits a source.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In the background, because servers of others can be slow.
 */
final class VisitSourceJob extends BackgroundJob {

	public const KEY = 'content_import.visit_source';

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $sources All sources.
	 * @param SourceVisitor          $visitor Fetches.
	 */
	public function __construct(
		private readonly ImportSourceRepository $sources,
		private readonly SourceVisitor $visitor,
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
		return __( 'Look for new articles', 'pressylo' );
	}

	/**
	 * Visits all whose time has come.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		foreach ( $this->sources->find_due() as $source ) {
			try {
				$this->visitor->visit( $source );
			} catch ( OutsideRequestException ) {
				// It is written down at the source, and tried again next time.
				continue;
			}
			if ( $progress->must_pause() ) {
				return;
			}
		}
		$progress->finish();
	}
}
