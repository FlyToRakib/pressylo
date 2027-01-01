<?php
/**
 * Live blogs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Short entries that readers get without loading the page again.
 */
final class LiveBlogsModule extends Module {

	private const SCRIPT = 'pressylo-live-blog';

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'live_blogs';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Live blogs', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Report minute by minute about an event. Readers see new entries without loading the page again.', 'pressylo' );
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
				'live_blogs_0001',
				array(
					'live_blogs'   => LiveBlogRepository::get_table_definition(),
					'live_updates' => LiveUpdateRepository::get_table_definition(),
				)
			),
			new Migration( 'live_blogs_0002', array( 'live_updates' => LiveUpdateRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'rest_api_init', static fn() => $container->get( LiveBlogRoute::class )->register() );
		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				$url = plugins_url( 'assets/live-blog.js', PRESSYLO_FILE );
				wp_register_script( self::SCRIPT, '' === $url ? false : $url, array(), PRESSYLO_VERSION, array( 'strategy' => 'defer' ) );
			}
		);
		add_filter( 'the_content', static fn( mixed $content ): string => self::add_entries( (string) $content, $container ), 100 );
		add_filter( 'pressylo_running_live_blogs', static fn( mixed $ids ): array => $container->get( LiveBlogRepository::class )->keep_running( array_values( array_map( intval( ... ), is_array( $ids ) ? $ids : array() ) ) ) );
		add_filter( 'pressylo_public_article', static fn( array $article ): array => self::add_state( $article, $container ) );
		add_filter( 'pressylo_article_data', static fn( array $data, array $article ): array => $container->get( LiveBlogView::class )->add_data( $data, $article ), 10, 2 );
		add_action(
			'pressylo_sample_article_added',
			static function ( int $id, string $format, string $language ) use ( $container ): void {
				if ( StoryFormat::LiveBlog->value === $format ) {
					$container->get( SampleLiveBlog::class )->add( $id, $language );
				}
			},
			10,
			3
		);
		foreach ( array( 'article_published', 'article_updated', 'article_unpublished', 'article_retracted' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( LiveBlogs::class )->write_file( $payload['article_id'] ) );
		}
		foreach ( array( 'live_blog_started', 'live_blog_ended', 'live_update_published', 'live_update_changed', 'live_update_removed' ) as $event ) {
			add_action( "pressylo_{$event}", static fn() => $container->get( PreparedLists::class )->mark_as_old() );
		}
		add_action(
			'before_delete_post',
			static function ( int $id ) use ( $container ): void {
				$row = $container->get( LiveBlogRepository::class )->find_for_article( $id );
				if ( $row ) {
					$container->get( LiveFile::class )->remove( $row['public_key'] );
					$container->get( LiveBlogRepository::class )->forget( $id );
				}
			}
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_live_blogs', __( 'Write live blogs', 'pressylo' ), 'live_blogs' ) );
		$registries->record_types->add(
			new RecordType(
				'live_blog',
				__( 'Live blogs', 'pressylo' ),
				'live_blogs',
				'manage_live_blogs',
				null,
				static function ( Actor $actor, int $id ) use ( $container ): bool {
					try {
						$container->get( Articles::class )->find( $id, $actor );
						return true;
					} catch ( ActionException ) {
						return false;
					}
				}
			)
		);
		$registries->public_events->add(
			new PublicEvent( 'live_update_published', __( 'A live entry was published', 'pressylo' ), 'live_blogs', has_article: true )
		);
		$registries->actions->add_classes(
			$container,
			ListLiveUpdates::class,
			StartLiveBlog::class,
			EndLiveBlog::class,
			PublishLiveUpdate::class,
			UpdateLiveUpdate::class,
			PinLiveUpdate::class,
			RemoveLiveUpdate::class
		);
	}

	/**
	 * Entries come after the text of the article, in every theme.
	 *
	 * @param string    $content   The text.
	 * @param Container $container Services.
	 */
	private static function add_entries( string $content, Container $container ): string {
		$id = (int) get_the_ID();
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) {
			return $content;
		}
		$article = $container->get( PublicArticles::class )->describe( $id );
		if ( ! $article || StoryFormat::LiveBlog->value !== $article['format'] || $article['is_retracted'] || str_contains( $content, 'class="pressylo-live"' ) ) {
			return $content;
		}
		$view    = $container->get( LiveBlogView::class );
		$page    = isset( $_GET[ LiveBlogView::PARAMETER ] ) && is_string( $_GET[ LiveBlogView::PARAMETER ] ) ? absint( wp_unslash( $_GET[ LiveBlogView::PARAMETER ] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the number of a page.
		$address = $page > 1 ? '' : $view->get_address( $id );
		if ( '' !== $address ) {
			wp_enqueue_script( self::SCRIPT );
			// Not in the page, where the text of an article could name another one.
			wp_add_inline_script( self::SCRIPT, 'window.pressyloLiveBlog = ' . wp_json_encode( $address, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}
		return $content . $view->render( $id, $page );
	}

	/**
	 * Tells themes whether a live blog is running.
	 *
	 * @param array<string, mixed> $article   Of PublicArticles.
	 * @param Container            $container Services.
	 * @return array<string, mixed>
	 */
	private static function add_state( array $article, Container $container ): array {
		if ( StoryFormat::LiveBlog->value === $article['format'] ) {
			$row                = $container->get( LiveBlogRepository::class )->find_for_article( $article['id'] );
			$article['is_live'] = LiveBlogStatus::Live->value === ( $row['status'] ?? '' );
			$article['label']   = $article['is_live'] ? LiveBlogStatus::Live->get_label() : $article['label'];
		}
		return $article;
	}
}
