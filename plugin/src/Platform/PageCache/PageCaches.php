<?php
/**
 * The caches that this website uses.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Extension\CdnProvider;
use Pressylo\Extension\PageCacheProvider;
use Pressylo\Extension\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Knows our adapters and those of other plugins.
 */
final class PageCaches {

	/**
	 * Adapters for plugins.
	 *
	 * @var Registry<PageCacheProvider>|null
	 */
	private ?Registry $plugins = null;

	/**
	 * Networks.
	 *
	 * @var Registry<CdnProvider>|null
	 */
	private ?Registry $networks = null;

	/**
	 * What is needed.
	 *
	 * @param Cloudflare $cloudflare The network that we know ourselves.
	 */
	public function __construct( private readonly Cloudflare $cloudflare ) {
	}

	/**
	 * All plugins that keep pages now. More than one is a problem.
	 *
	 * @return list<PageCacheProvider>
	 */
	public function get_active_plugins(): array {
		if ( ! $this->plugins ) {
			$this->plugins = new Registry( PageCacheProvider::class );
			$this->plugins->add( new LiteSpeedCache(), new WpSuperCache(), new W3TotalCache(), new WpFastestCache(), new WpOptimize() );
			/**
			 * Adds an adapter for another plugin that keeps pages.
			 *
			 * @since 0.1.0
			 *
			 * @param Registry<PageCacheProvider> $registry All adapters.
			 */
			do_action( 'pressylo_register_page_cache_providers', $this->plugins );
		}
		return array_values( array_filter( $this->plugins->get_all(), static fn( PageCacheProvider $plugin ): bool => $plugin->is_active() ) );
	}

	/**
	 * All networks that are connected.
	 *
	 * @return list<CdnProvider>
	 */
	public function get_connected_networks(): array {
		if ( ! $this->networks ) {
			$this->networks = new Registry( CdnProvider::class );
			$this->networks->add( $this->cloudflare );
			/**
			 * Adds another network.
			 *
			 * @since 0.1.0
			 *
			 * @param Registry<CdnProvider> $registry All networks.
			 */
			do_action( 'pressylo_register_cdn_providers', $this->networks );
		}
		return array_values( array_filter( $this->networks->get_all(), static fn( CdnProvider $network ): bool => $network->is_connected() ) );
	}
}
