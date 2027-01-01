<?php
/**
 * Search and AI search.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Setup\NextSteps;
use WP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that helps people to find the newspaper. It works without any
 * setting.
 */
final class SeoModule extends Module {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'seo';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Search and AI search', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Titles, data for search engines, sitemaps, feeds, robots rules and old addresses.', 'pressylo' );
	}

	/**
	 * Modules it needs.
	 *
	 * @return list<string>
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'seo_0001',
				array(
					'redirects'           => RedirectRepository::get_table_definition(),
					'partner_feeds'       => PartnerFeedRepository::get_table_definition(),
					'index_now_addresses' => IndexNowAddressRepository::get_table_definition(),
					'search_problems'     => SearchProblemRepository::get_table_definition(),
				)
			),
			new Migration( 'seo_0002', array( 'checked_links' => CheckedLinkRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_next_steps', static fn( array $steps ): array => array( ...$steps, NextSteps::describe( 'search_console', __( 'Connect Google Search Console', 'pressylo' ), 'settings/search', '' !== $container->get( SearchSettings::class )->read()['google_code'] ) ) );
		// At once: after an update, modules start when "after_setup_theme" is over.
		ShareImages::register();
		// Other plugins are all there now.
		add_action( 'init', static fn() => HeadTags::register( $container ) );
		Sitemaps::register( $container );
		Feeds::register( $container );
		Redirects::register( $container );
		MovedAddresses::register( $container );
		IndexNow::register( $container );
		add_filter( 'robots_txt', static fn( string $text, mixed $is_public ): string => $container->get( RobotsFile::class )->add_rules( $text, (bool) $is_public ), 20, 2 );
		add_action(
			'parse_request',
			static function ( WP $request ) use ( $container ): void {
				if ( str_starts_with( $request->request, 'news-sitemap' ) ) {
					$container->get( NewsSitemap::class )->answer( $request );
				} elseif ( 'llms.txt' === $request->request ) {
					$container->get( LlmsFile::class )->answer( $request );
				}
			}
		);
		foreach ( array( 'article_published', 'article_updated' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( ArticleChecker::class )->check( (int) $payload['article_id'] ) );
		}
		add_action( 'pressylo_article_unpublished', static fn( array $payload ) => $container->get( SearchProblemRepository::class )->forget( (int) $payload['article_id'] ) );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( SearchProblemRepository::class )->forget( $id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'edit_seo', __( 'See and repair search health', 'pressylo' ), 'seo' ),
			new Permission( 'manage_redirects', __( 'Lead old addresses to new ones', 'pressylo' ), 'seo' ),
			new Permission( 'manage_search_access', __( 'Decide about robots, feeds and search engines', 'pressylo' ), 'seo' ),
		);
		$registries->settings_sections->add( SearchSettings::describe_section() );
		$registries->health_checks->add(
			new HealthCheck( 'seo.robots', __( 'Search engines', 'pressylo' ), 'seo', RobotsFile::find_problems( ... ) ),
			new HealthCheck( 'seo.sitemap', __( 'Sitemap for search engines', 'pressylo' ), 'seo', PageProbe::find_problems( ... ) ),
			new HealthCheck( 'seo.slow_pages', __( 'Slow pages', 'pressylo' ), 'seo', PageProbe::find_slow_pages( ... ), is_advice: true ),
			new HealthCheck( 'seo.index_now', __( 'Messages to search engines', 'pressylo' ), 'seo', static fn(): array => $container->get( IndexNow::class )->find_problems() ),
		);
		$registries->recurring_tasks->add(
			new RecurringTask( 'seo.tell_search_engines', __( 'Tell search engines about news', 'pressylo' ), 'seo', 'minute', static fn() => $container->get( IndexNow::class )->send() ),
			new RecurringTask( 'seo.check_articles', __( 'Check articles for search engines', 'pressylo' ), 'seo', 'hour', static fn() => $container->get( ArticleChecker::class )->run() ),
			new RecurringTask( 'seo.check_links', __( 'Try the links in articles', 'pressylo' ), 'seo', 'hour', static fn() => $container->get( LinkChecker::class )->run() ),
			new RecurringTask( 'seo.open_own_pages', __( 'Open the sitemap and some pages', 'pressylo' ), 'seo', 'day', static fn() => $container->get( PageProbe::class )->run() ),
			new RecurringTask(
				'seo.clean_up_addresses',
				__( 'Forget old missing addresses', 'pressylo' ),
				'seo',
				'day',
				static function () use ( $container ): void {
					$container->get( Redirects::class )->clean_up();
					$container->get( LinkChecker::class )->clean_up();
				}
			),
		);
		$registries->actions->add_classes(
			$container,
			CheckArticleSeo::class,
			RepairArticleSeo::class,
			GetSearchHealth::class,
			ListSearchProblems::class,
			ListRedirects::class,
			ListMissingAddresses::class,
			CreateRedirect::class,
			DeleteRedirect::class,
			ListRobots::class,
			ListPartnerFeeds::class,
			CreatePartnerFeed::class,
			DeletePartnerFeed::class
		);
	}
}
