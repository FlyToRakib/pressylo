<?php
/**
 * Job: automations that wait.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes on until nothing waits or the time is over.
 */
final class RunAutomationsJob extends BackgroundJob {

	public const KEY = 'automations.run_automations';

	/**
	 * What is needed.
	 *
	 * @param AutomationRunner $runner Runs them.
	 */
	public function __construct( private readonly AutomationRunner $runner ) {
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
		return __( 'Run automations', 'pressylo' );
	}

	/**
	 * Runs them.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->runner->run_waiting( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
