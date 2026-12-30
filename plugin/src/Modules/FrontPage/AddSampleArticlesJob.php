<?php
/**
 * Adds the sample newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One article after the other, because pictures need time.
 */
final class AddSampleArticlesJob implements BackgroundJob {

	public const KEY = 'front_page.add_sample_articles';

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
		return __( 'Add sample articles', 'pressylo' );
	}

	/**
	 * Does as much as fits into one turn.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is always about all samples.
		$total = $this->sample->count_articles();
		$progress->set_total( $total );
		while ( ! $progress->must_pause() ) {
			$number = (int) ( $progress->get_position()['next'] ?? 0 );
			if ( $number >= $total ) {
				$this->sample->set_state( 'ready', $total );
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $number ): array {
					$this->sample->add_article( $number );
					$this->sample->set_state( 'adding', $number + 1 );
					return array( array( 'next' => $number + 1 ), 1 );
				}
			);
		}
	}
}
