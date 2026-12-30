<?php
/**
 * Takes old pages out of all caches.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order matters: first the cache on the server, then the network. Else the
 * network would fetch the old page again.
 */
final class PageCacheCleaner {

	private const LOG = 'pressylo_cleared_pages';

	/**
	 * More pages than this are not named one by one.
	 */
	private const MOST_ADDRESSES = 200;

	/**
	 * What the network must clear when the answer is sent.
	 *
	 * @var ChangedPages|null
	 */
	private ?ChangedPages $waiting = null;

	/**
	 * What is needed.
	 *
	 * @param PageCaches $caches   Caches in use.
	 * @param Database   $database Waits until everything is saved.
	 * @param JobRunner  $jobs     Asks the network.
	 */
	public function __construct(
		private readonly PageCaches $caches,
		private readonly Database $database,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * These pages have changed.
	 *
	 * @param ChangedPages $pages The pages.
	 */
	public function clear( ChangedPages $pages ): void {
		$this->database->after_commit( fn() => $this->clear_saved( $pages ) );
	}

	/**
	 * Clears the cache on the server at once, and the network after the answer.
	 *
	 * @param ChangedPages $pages The pages.
	 */
	private function clear_saved( ChangedPages $pages ): void {
		if ( ! $this->waiting ) {
			add_action( 'shutdown', $this->finish( ... ), 20 );
		}
		$all           = ( $this->waiting ?? new ChangedPages() )->add( $pages );
		$is_all        = $all->is_all || count( $all->addresses ) > self::MOST_ADDRESSES;
		$is_done       = $this->waiting->is_all ?? false;
		$this->waiting = $is_all ? new ChangedPages( is_all: true ) : $all;
		if ( $is_done ) {
			return;
		}
		foreach ( $this->caches->get_active_plugins() as $plugin ) {
			if ( $is_all ) {
				$plugin->clear_all();
			} elseif ( ! $plugin->clear_marks( $pages->marks ) ) {
				$plugin->clear_addresses( $pages->addresses );
			}
		}
		/**
		 * Lets a host or another plugin clear its own cache of pages.
		 *
		 * @since 0.1.0
		 *
		 * @param list<string> $addresses Full addresses.
		 * @param bool         $is_all    Whether every page has changed. Then there are no addresses.
		 */
		do_action( 'pressylo_purge_urls', $is_all ? array() : $pages->addresses, $is_all );
	}

	/**
	 * The answer is on its way: now the network, and the notes for the owner.
	 */
	public function finish(): void {
		$pages         = $this->waiting;
		$this->waiting = null;
		if ( ! $pages ) {
			return;
		}
		$has_network = (bool) $this->caches->get_connected_networks();
		$this->write_log( $pages, $has_network ? 'waiting' : '' );
		if ( ! $has_network ) {
			return;
		}
		$job = $this->jobs->add( ClearNetworkPagesJob::KEY, get_object_vars( $pages ), 0, JobRunner::PRIORITY_URGENT );
		foreach ( array( 'fastcgi_finish_request', 'litespeed_finish_request' ) as $function ) {
			if ( function_exists( $function ) ) {
				// Nobody waits any longer, so it can be done here at once.
				$function();
				$this->jobs->run( $job );
				return;
			}
		}
	}

	/**
	 * Clears the networks. Called by the job.
	 *
	 * @param ChangedPages $pages The pages.
	 */
	public function clear_networks( ChangedPages $pages ): void {
		foreach ( $this->caches->get_connected_networks() as $network ) {
			if ( $pages->is_all ) {
				$network->clear_all();
			} elseif ( ! $network->clear_marks( $pages->marks ) ) {
				$network->clear_addresses( $pages->addresses );
			}
		}
		$this->change_log( 'done' );
	}

	/**
	 * The network did not answer for hours.
	 */
	public function give_up(): void {
		$this->change_log( 'failed' );
		Events::send(
			'service_needs_help',
			array(
				'check'   => 'platform.page_cache',
				'label'   => __( 'Cache of pages', 'pressylo' ),
				'problem' => __( 'Changed pages could not be cleared from the network. Readers may still see old pages. Open "Speed" and clear everything.', 'pressylo' ),
			),
			Actor::for_system()
		);
	}

	/**
	 * What was cleared last, the newest first.
	 *
	 * @return list<array{cleared_at: string, page_count: int, address: string, is_all: bool, network: string}> "network" is empty, waiting, done or failed.
	 */
	public function get_log(): array {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? array_values( $log ) : array();
	}

	/**
	 * Writes down what was cleared.
	 *
	 * @param ChangedPages $pages The pages.
	 * @param string       $state State of the network.
	 */
	private function write_log( ChangedPages $pages, string $state ): void {
		$entry = array(
			'cleared_at' => gmdate( 'Y-m-d H:i:s' ),
			'page_count' => count( $pages->addresses ),
			'address'    => $pages->addresses[0] ?? '',
			'is_all'     => $pages->is_all,
			'network'    => $state,
		);
		update_option( self::LOG, array_slice( array( $entry, ...$this->get_log() ), 0, 20 ), false );
	}

	/**
	 * All that waited was done, or was given up.
	 *
	 * @param string $state New state.
	 */
	private function change_log( string $state ): void {
		$log = array_map( static fn( array $entry ): array => 'waiting' === $entry['network'] ? array_merge( $entry, array( 'network' => $state ) ) : $entry, $this->get_log() );
		update_option( self::LOG, $log, false );
	}
}
