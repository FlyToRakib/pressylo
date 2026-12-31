<?php
/**
 * The Newsroom page and what belongs to it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Admin\AdminMenu;
use Pressylo\Platform\Auth\SecuritySettings;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\GetBrand;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Platform\Brand\UpdateBrand;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Newsroom\ConfirmSiteAddress;
use Pressylo\Platform\Newsroom\DeleteSavedView;
use Pressylo\Platform\Newsroom\GetUpdates;
use Pressylo\Platform\Newsroom\ListSavedViews;
use Pressylo\Platform\Newsroom\ListWebsitePages;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Newsroom\NewsroomPage;
use Pressylo\Platform\Newsroom\NewsroomTranslations;
use Pressylo\Platform\Newsroom\SavedViewRepository;
use Pressylo\Platform\Newsroom\SaveView;
use Pressylo\Platform\Newsroom\SearchRecords;
use Pressylo\Platform\Newsroom\UpdateOwnPreferences;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page, brand, search, saved views and preferences.
 */
final class NewsroomModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'newsroom';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Newsroom', 'pressylo' );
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
		return array( new Migration( 'newsroom_0001', array( 'saved_views' => SavedViewRepository::get_table_definition() ) ) );
	}

	/**
	 * Connects the page with WordPress. Nothing is made before WordPress asks.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$address = $container->get( NewsroomAddress::class );
		$request = $address->read_request();
		if ( null !== $request && ! is_admin() && 'cli' !== PHP_SAPI ) {
			add_filter( 'get_available_languages', array( NewsroomTranslations::class, 'add_own_languages' ) );
			// Everything is loaded, but no query of WordPress and nothing of the theme has run.
			add_action( 'wp_loaded', static fn() => $container->get( NewsroomPage::class )->answer( $request ), PHP_INT_MAX );
		}
		add_action( 'admin_init', array( $address, 'choose_free_base' ) );
		add_action( 'admin_init', static fn() => self::lead_to_newsroom( $container ), 1 );
		add_action( 'admin_menu', static fn() => $container->get( AdminMenu::class )->register() );
		add_action( 'admin_notices', static fn() => $container->get( AdminMenu::class )->print_start_notice() );
		add_filter( 'plugin_action_links_' . plugin_basename( PRESSYLO_FILE ), static fn( array $links ): array => $container->get( AdminMenu::class )->add_plugin_link( $links ) );
		add_filter( 'wp_unique_post_slug', static fn( string $slug, int $id, string $status, string $type, int $parent_id ): string => $address->keep_address_free( $slug, $type, $parent_id ), 10, 5 );
		add_action( 'after_switch_theme', array( Brand::class, 'keep_logo' ), 10, 2 );
		add_action( 'wp_head', static fn() => $container->get( Brand::class )->show_drawn_icon(), 99 );
		add_filter( 'site_icon_meta_tags', static fn( mixed $tags ): array => $container->get( Brand::class )->add_dark_icon( (array) $tags ) );
		add_action( 'deleted_user', static fn( int $user_id ) => $container->get( SavedViewRepository::class )->forget_user( $user_id ) );
	}

	/**
	 * Leads the staff from wp-admin to the Newsroom, when the newspaper wants it.
	 * Requests of programs go on.
	 *
	 * @param Container $container Services.
	 */
	private static function lead_to_newsroom( Container $container ): void {
		$user = wp_get_current_user();
		if ( ! $user->exists() || wp_doing_ajax() || wp_doing_cron() || 'admin-post.php' === ( $GLOBALS['pagenow'] ?? '' ) || ! $container->get( SecuritySettings::class )->is_only_for_newsroom( $user ) ) {
			return;
		}
		wp_safe_redirect( $container->get( NewsroomAddress::class )->get_url() );
		exit;
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->settings_sections->add( Publication::get_settings_section() );
		$registries->actions->add_classes(
			$container,
			GetUpdates::class,
			ListWebsitePages::class,
			UpdateOwnPreferences::class,
			SearchRecords::class,
			ListSavedViews::class,
			SaveView::class,
			DeleteSavedView::class,
			GetBrand::class,
			UpdateBrand::class,
			ConfirmSiteAddress::class
		);
	}
}
