<?php
/**
 * The website that readers see.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front page, own pages, look and the functions for themes.
 */
final class FrontPageModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'front_page';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Front page', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( LatestPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		require_once dirname( PRESSYLO_FILE ) . '/src/Theme/functions.php';
		PublicPages::register( $container );
		Appearance::register( $container );
		SampleNewspaper::register();
		foreach ( array( 'article_published', 'article_updated', 'article_unpublished', 'article_retracted', 'section_updated', 'section_deleted', 'topic_updated', 'topic_deleted' ) as $event ) {
			add_action( "pressylo_{$event}", static fn() => $container->get( PreparedLists::class )->mark_as_old() );
		}
		add_action( 'switch_theme', static fn() => $container->get( PreparedLists::class )->mark_as_old() );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_appearance', __( 'Change how the website looks', 'pressylo' ), 'front_page', true ) );
		$registries->background_jobs->add( $container->get( AddSampleArticlesJob::class ), $container->get( RemoveSampleArticlesJob::class ) );
		$registries->actions->add_classes(
			$container,
			GetAppearance::class,
			UpdateAppearance::class,
			GetSampleNewspaper::class,
			AddSampleNewspaper::class,
			RemoveSampleNewspaper::class
		);
	}
}
