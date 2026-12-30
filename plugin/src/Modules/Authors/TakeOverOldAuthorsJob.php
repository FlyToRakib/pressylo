<?php
/**
 * Takes over the authors of another plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Some articles after the other, also when there are very many.
 */
final class TakeOverOldAuthorsJob extends BackgroundJob {

	public const KEY = 'authors.take_over_old_authors';

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param OldAuthors $old_authors Reads and saves them.
	 */
	public function __construct( private readonly OldAuthors $old_authors ) {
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
		return __( 'Take over authors of another plugin', 'pressylo' );
	}

	/**
	 * Does as much as fits into one turn.
	 *
	 * @param array<string, mixed> $arguments "user_id" of who started it.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		while ( ! $progress->must_pause() ) {
			$ids = $this->old_authors->find_articles( (int) ( $progress->get_position()['last_id'] ?? 0 ), self::PORTION );
			if ( ! $ids ) {
				$this->old_authors->set_state( 'done' );
				Events::send( 'authors_taken_over', array(), Actor::for_system() );
				$progress->finish();
				return;
			}
			$progress->save_portion(
				function () use ( $ids, $arguments ): array {
					foreach ( $ids as $id ) {
						$this->old_authors->take_over( $id, (int) ( $arguments['user_id'] ?? 0 ) );
					}
					return array( array( 'last_id' => end( $ids ) ), count( $ids ) );
				}
			);
		}
	}
}
