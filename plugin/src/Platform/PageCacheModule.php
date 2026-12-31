<?php
/**
 * Finished pages in caches: headers, clearing and Cloudflare.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Http\ConnectedAccountRepository;
use Pressylo\Platform\PageCache\ChangedPages;
use Pressylo\Platform\PageCache\ClearNetworkPagesJob;
use Pressylo\Platform\PageCache\ClearSiteCache;
use Pressylo\Platform\PageCache\ConnectCdn;
use Pressylo\Platform\PageCache\DisconnectCdn;
use Pressylo\Platform\PageCache\GetCacheStatus;
use Pressylo\Platform\PageCache\LiteSpeedCache;
use Pressylo\Platform\PageCache\PageCacheCleaner;
use Pressylo\Platform\PageCache\PageCachePolicy;
use Pressylo\Platform\PageCache\PageCacheStatus;
use Pressylo\Platform\PageCache\TestSiteCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works without any cache. With one, pages reach readers much faster.
 */
final class PageCacheModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'page_cache';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Speed', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array( new Migration( 'page_cache_0001', array( 'connected_accounts' => ConnectedAccountRepository::get_table_definition() ) ) );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		LiteSpeedCache::register();
		// Late, so every plugin had its turn to say that a page is private.
		add_action( 'template_redirect', static fn() => $container->get( PageCachePolicy::class )->send(), 1000 );
		foreach ( array( 'switch_theme', 'customize_save_after', 'upgrader_process_complete', 'wp_update_nav_menu', 'update_option_blogname', 'update_option_blogdescription', 'update_option_permalink_structure', 'update_option_sidebars_widgets', 'update_option_pressylo_publication_settings' ) as $hook ) {
			add_action( $hook, static fn() => $container->get( PageCacheCleaner::class )->clear( new ChangedPages( is_all: true ) ), 20, 0 );
		}
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_cache', __( 'Manage speed and caches', 'pressylo' ), 'page_cache', true ) );
		$registries->encrypted_tables->add( new EncryptedTable( 'connected_accounts', __( 'Connected services', 'pressylo' ), 'page_cache', array( 'credentials_encrypted' => ConnectedAccountRepository::PURPOSE ) ) );
		$registries->background_jobs->add( new ClearNetworkPagesJob( static fn(): PageCacheCleaner => $container->get( PageCacheCleaner::class ) ) );
		$registries->health_checks->add(
			new HealthCheck( 'platform.page_cache', __( 'Cache of pages', 'pressylo' ), 'page_cache', static fn(): array => $container->get( PageCacheStatus::class )->find_problems() ),
			new HealthCheck( 'platform.page_cache_advice', __( 'Speed of the website', 'pressylo' ), 'page_cache', static fn(): array => $container->get( PageCacheStatus::class )->find_advice(), true )
		);
		$registries->actions->add_classes( $container, GetCacheStatus::class, ClearSiteCache::class, ConnectCdn::class, DisconnectCdn::class, TestSiteCache::class );
	}
}
