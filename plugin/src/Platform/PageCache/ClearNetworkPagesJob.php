<?php
/**
 * Asks the network to forget pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Closure;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs again later when the network does not answer.
 */
final class ClearNetworkPagesJob extends BackgroundJob {

	public const KEY = 'platform.clear_network_pages';

	/**
	 * What is needed.
	 *
	 * @param Closure(): PageCacheCleaner $get_cleaner The cleaner needs all jobs itself, so it is made later.
	 */
	public function __construct( private readonly Closure $get_cleaner ) {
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
		return __( 'Clear pages from the network', 'pressylo' );
	}

	/**
	 * Clears them.
	 *
	 * @param array<string, mixed> $arguments The pages.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		( $this->get_cleaner )()->clear_networks( new ChangedPages( $arguments['marks'], $arguments['addresses'], $arguments['is_all'] ) );
		$progress->finish();
	}

	/**
	 * Tells the owner.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 */
	public function give_up( array $arguments ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Part of the base class.
		( $this->get_cleaner )()->give_up();
	}
}
