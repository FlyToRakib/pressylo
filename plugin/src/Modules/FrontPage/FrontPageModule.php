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
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Newsroom\ListSearch;
use Pressylo\Theme\NewsBlocks;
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
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'front_page_0001',
				array(
					'front_page_versions'   => FrontPageVersionRepository::get_table_definition(),
					'front_page_placements' => FrontPagePlacementRepository::get_table_definition(),
				)
			),
		);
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
		FrontPage::register( $container );
		NewsBlocks::register();
		SampleNewspaper::register();
		PageChanges::register( $container );
		foreach ( array( 'article_published', 'article_updated', 'article_unpublished', 'article_retracted', 'section_updated', 'section_deleted', 'topic_updated', 'topic_deleted' ) as $event ) {
			add_action( "pressylo_{$event}", static fn() => $container->get( PreparedLists::class )->mark_as_old() );
		}
		add_action( 'switch_theme', static fn() => $container->get( PreparedLists::class )->mark_as_old() );
		add_action(
			'pressylo_breaking_news_published',
			static function ( array $payload ) use ( $container ): void {
				$container->get( BreakingBar::class )->add_article( $payload['article_id'] );
			}
		);
		add_action( 'pressylo_section_deleted', static fn( array $payload ) => $container->get( FrontPageVersionRepository::class )->forget_page( PlannedPage::section( $payload['section_id'] )->key ) );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( FrontPagePlacementRepository::class )->forget_article( $id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'manage_appearance', __( 'Change how the website looks', 'pressylo' ), 'front_page', true ),
			new Permission( 'manage_front_page', __( 'Arrange the front page and section pages', 'pressylo' ), 'front_page' ),
			new Permission( 'manage_breaking_bar', __( 'Change the breaking news bar', 'pressylo' ), 'front_page', true ),
			new Permission( 'manage_pages', __( 'Write pages such as “About us”', 'pressylo' ), 'front_page' ),
			new Permission( 'manage_menus', __( 'Change the menus of the website', 'pressylo' ), 'front_page' ),
		);
		$registries->record_types->add( new RecordType( 'page', __( 'Pages', 'pressylo' ), 'front_page', 'manage_pages' ) );
		$registries->recurring_tasks->add( new RecurringTask( 'front_page.do_what_is_due', __( 'Publish planned front pages in time', 'pressylo' ), 'front_page', 'minute', static fn() => $container->get( PagePlans::class )->do_what_is_due() ) );
		$registries->background_jobs->add( $container->get( AddSampleArticlesJob::class ), $container->get( RemoveSampleArticlesJob::class ) );
		$registries->public_events->add(
			new PublicEvent( 'front_page_published', __( 'The front page was changed', 'pressylo' ), 'front_page' )
		);
		$registries->search_providers->add(
			new ListSearch(
				$container,
				'page',
				__( 'Pages', 'pressylo' ),
				'manage_pages',
				'front_page.list_pages',
				static fn( array $record ): array => array(
					'record_id' => $record['id'],
					'title'     => '' === $record['title'] ? __( 'Without a title', 'pressylo' ) : $record['title'],
					'subtitle'  => $record['slug'],
					'route'     => "/pages/{$record['id']}",
				)
			)
		);
		$registries->actions->add_classes(
			$container,
			GetFrontPage::class,
			SaveFrontPageDraft::class,
			PublishFrontPage::class,
			DiscardFrontPageDraft::class,
			ListFrontPageVersions::class,
			RestoreFrontPageVersion::class,
			GetBreakingBar::class,
			UpdateBreakingBar::class,
			ListPages::class,
			GetPage::class,
			CreatePage::class,
			UpdatePage::class,
			PublishPage::class,
			TrashPage::class,
			RestorePage::class,
			ListMenus::class,
			UpdateMenu::class,
			GetAppearance::class,
			UpdateAppearance::class,
			GetSampleNewspaper::class,
			AddSampleNewspaper::class,
			RemoveSampleNewspaper::class
		);
	}
}
