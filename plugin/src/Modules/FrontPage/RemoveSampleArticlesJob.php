<?php
/**
 * Removes the sample newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles first, then pictures, sections and authors.
 */
final class RemoveSampleArticlesJob implements BackgroundJob {

	public const KEY = 'front_page.remove_sample_articles';

	/**
	 * What is needed.
	 *
	 * @param SampleNewspaper $sample The samples.
	 */
	public function __construct( private readonly SampleNewspaper $sample ) {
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
		return __( 'Remove sample articles', 'pressylo' );
	}

	/**
	 * Does as much as fits into one turn.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is always about all samples.
		while ( ! $progress->must_pause() ) {
			$count = 0;
			$progress->save_portion(
				function () use ( &$count ): array {
					$count = $this->sample->remove( 5 );
					return array( array( 'step' => 'running' ), $count );
				}
			);
			if ( 0 === $count ) {
				$this->sample->set_state( 'none' );
				$progress->finish();
				return;
			}
		}
	}
}
