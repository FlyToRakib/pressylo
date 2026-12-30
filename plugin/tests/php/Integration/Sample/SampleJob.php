<?php
/**
 * Work in portions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use RuntimeException;

/**
 * Adds notes, two in a portion, or fails.
 */
final class SampleJob extends BackgroundJob {

	/**
	 * How often it was given up.
	 *
	 * @var int
	 */
	public static int $given_up = 0;

	public function __construct( private readonly NoteRepository $notes ) {}

	public function get_key(): string {
		return 'sample.add_notes';
	}

	public function get_label(): string {
		return 'Add notes';
	}

	public function run( array $arguments, JobProgress $progress ): void {
		do {
			$next = $progress->get_position()['next'] ?? 1;
			if ( $next > $arguments['count'] ) {
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $next, $arguments ): array {
					foreach ( array( $next, $next + 1 ) as $number ) {
						$this->notes->insert(
							array(
								'section_id' => 1,
								'title'      => "Note $number",
							)
						);
						if ( ( $arguments['fails_at'] ?? 0 ) === $number ) {
							throw new RuntimeException( 'Stopped.' );
						}
					}
					return array( array( 'next' => $next + 2 ), 2 );
				}
			);
		} while ( ! $progress->must_pause() );
	}

	public function give_up( array $arguments ): void {
		++self::$given_up;
	}
}
