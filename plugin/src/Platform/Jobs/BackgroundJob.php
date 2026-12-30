<?php
/**
 * Base of all long work.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use Pressylo\Extension\Registrable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Work that is done in small portions, e.g. for each hundred articles.
 */
abstract class BackgroundJob implements Registrable {

	/**
	 * Name that people see.
	 */
	abstract public function get_label(): string;

	/**
	 * Does portions with JobProgress::save_portion() until there is no more
	 * work or JobProgress::must_pause() says stop. It goes on later at the
	 * saved position.
	 *
	 * @param array<string, mixed> $arguments What the job is about.
	 * @param JobProgress          $progress  Position and time.
	 */
	abstract public function run( array $arguments, JobProgress $progress ): void;

	/**
	 * Called after the last failed try. A person can still start the job again,
	 * and then run() goes on at the saved position.
	 *
	 * @param array<string, mixed> $arguments What the job is about.
	 */
	public function give_up( array $arguments ): void {
	}
}
