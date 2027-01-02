<?php
/**
 * Articles, their versions and their publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Settings\SettingsRepository;
use Pressylo\Theme\PublicPage;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The heart of Pressylo. Always on.
 */
final class ArticlesModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'articles';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Articles', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( CorrectionsPage::class );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'articles_0001',
				array(
					'article_details' => ArticleDetailsRepository::get_table_definition(),
					'article_terms'   => ArticleTermRepository::get_table_definition(),
					'article_search'  => ArticleSearchRepository::get_table_definition(),
					'preview_links'   => PreviewLinkRepository::get_table_definition(),
					'corrections'     => CorrectionRepository::get_table_definition(),
				)
			),
			new Migration( 'articles_0002', array( 'article_details' => ArticleDetailsRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Listens to WordPress, wherever an article is changed.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter(
			'pressylo_newsroom_start',
			static fn( array $values ): array => $values + array(
				'story_formats' => (object) StoryFormat::get_own(),
				'used_formats'  => $container->get( SettingsRepository::class )->get( EditorialSettings::SECTION )['used_formats'],
			)
		);
		PublicationGuard::register( $container );
		PreviewPage::register( $container );
		ReaderLists::register( $container );
		ArticleDisplay::register( $container );
		OutsideContent::register( $container );
		$container->get( SiteAddresses::class )->register();
		add_filter( 'pressylo_hand_over_work', static fn( mixed $count, int $user_id, int $new_user_id ): int => (int) $count + $container->get( ArticleDetailsRepository::class )->give_open_to( $user_id, $new_user_id ), 10, 3 );
		add_action(
			'deleted_user',
			static function ( int $user_id, ?int $new_user_id ) use ( $container ): void {
				if ( $new_user_id ) {
					$container->get( ArticleDetailsRepository::class )->follow_new_author( $user_id, $new_user_id );
				}
			},
			10,
			2
		);
		add_action(
			'admin_init',
			static function () use ( $container ): void {
				if ( current_user_can( 'manage_options' ) ) {
					$container->get( SiteAddresses::class )->choose_for_new_site();
				}
			}
		);
		add_filter( 'the_content', static fn( mixed $content ): string => $container->get( Corrections::class )->replace_retracted( (string) $content ), 100 );
		// A draft may lose its last word, and an empty one can be thrown away.
		add_filter( 'wp_insert_post_empty_content', static fn( bool $is_empty, array $post ): bool => $is_empty && ( empty( $post['ID'] ) || 'post' !== ( $post['post_type'] ?? '' ) ), 10, 2 );
		add_action(
			'pressylo_bylines_replaced',
			static function ( int $id ) use ( $container ): void {
				$post = get_post( $id );
				if ( $post ) {
					$container->get( ArticleSync::class )->sync( $post, may_change_stage: false );
				}
			}
		);
		add_action( 'wp_after_insert_post', static fn( int $id, WP_Post $post, bool $is_old, ?WP_Post $before ) => $container->get( ArticleSync::class )->on_saved( $id, $post, $before ), 10, 4 );
		foreach ( array(
			'set_object_terms'           => 3,
			'deleted_term_relationships' => 2,
		) as $hook => $place ) {
			add_action(
				$hook,
				static function ( int $id, mixed ...$values ) use ( $container, $place ): void {
					if ( in_array( $values[ $place - 1 ] ?? '', array( 'category', 'post_tag' ), true ) ) {
						$container->get( ArticleSync::class )->on_terms_changed( $id );
					}
				},
				10,
				$place + 1
			);
		}
		add_action(
			'deleted_post',
			static function ( int $id, WP_Post $post ) use ( $container ): void {
				if ( 'post' === $post->post_type ) {
					$container->get( ArticleSync::class )->on_deleted( $id );
					$container->get( CorrectionRepository::class )->forget( $id );
				}
			},
			10,
			2
		);
		$parents = array();
		add_action(
			'edit_terms',
			static function ( int $id, string $taxonomy ) use ( &$parents ): void {
				if ( 'category' === $taxonomy ) {
					$parents[ $id ] = self::get_parent( $id );
				}
			},
			10,
			2
		);
		add_action(
			'edited_category',
			static function ( int $id ) use ( &$parents, $container ): void {
				if ( isset( $parents[ $id ] ) && self::get_parent( $id ) !== $parents[ $id ] ) {
					$container->get( JobRunner::class )->add( UpdateArticleListsJob::KEY, array( 'section_id' => $id ) );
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
		$registries->permissions->add(
			new Permission( 'create_articles', __( 'Write articles', 'pressylo' ), 'articles', true ),
			new Permission( 'edit_own_articles', __( 'Change own articles', 'pressylo' ), 'articles', true ),
			new Permission( 'edit_articles', __( 'Change articles of others', 'pressylo' ), 'articles' ),
			new Permission( 'edit_published_articles', __( 'Change published articles', 'pressylo' ), 'articles' ),
			new Permission( 'publish_articles', __( 'Publish articles', 'pressylo' ), 'articles' ),
			new Permission( 'publish_breaking_news', __( 'Publish breaking news', 'pressylo' ), 'articles' ),
			new Permission( 'unpublish_articles', __( 'Unpublish articles', 'pressylo' ), 'articles' ),
			new Permission( 'delete_articles', __( 'Delete articles', 'pressylo' ), 'articles' ),
			new Permission( 'share_previews', __( 'Share drafts by a link', 'pressylo' ), 'articles' ),
			new Permission( 'manage_corrections', __( 'Correct and retract articles', 'pressylo' ), 'articles' ),
			new Permission( 'set_embargo', __( 'Set an embargo', 'pressylo' ), 'articles' ),
		);
		$registries->settings_sections->add( EditorialSettings::describe_section() );
		$registries->record_types->add(
			new RecordType(
				'post',
				__( 'Articles', 'pressylo' ),
				'articles',
				'access_newsroom',
				static fn( int $id ): ?array => self::find_scope( $container, $id ),
				static fn( Actor $actor, int $id ): bool => $container->get( ArticleAccess::class )->get_visible_scope( $actor )->contains( self::find_scope( $container, $id ) ?? array() )
			)
		);
		$registries->search_providers->add( $container->get( ArticleSearch::class ) );
		$registries->background_jobs->add( $container->get( AddArticleDetailsJob::class ), $container->get( UpdateArticleListsJob::class ) );
		$registries->recurring_tasks->add(
			new RecurringTask( 'articles.do_what_is_due', __( 'Publish and end articles in time', 'pressylo' ), 'articles', 'minute', static fn() => $container->get( ArticleClock::class )->run() ),
			new RecurringTask( 'articles.find_old_articles', __( 'Prepare older articles', 'pressylo' ), 'articles', 'hour', static fn() => self::find_old_articles( $container ) ),
			new RecurringTask( 'articles.delete_old_preview_links', __( 'Remove old preview links', 'pressylo' ), 'articles', 'day', static fn() => $container->get( PreviewLinkRepository::class )->delete_old() ),
		);
		$registries->public_events->add(
			new PublicEvent( 'article_created', __( 'An article was created', 'pressylo' ), 'articles', has_article: true, is_once: true ),
			new PublicEvent( 'article_published', __( 'An article was published', 'pressylo' ), 'articles', has_article: true, is_once: true ),
			new PublicEvent( 'article_updated', __( 'A public article was changed', 'pressylo' ), 'articles', has_article: true ),
			new PublicEvent( 'article_unpublished', __( 'An article was taken off the website', 'pressylo' ), 'articles', has_article: true ),
			new PublicEvent( 'article_retracted', __( 'An article was withdrawn', 'pressylo' ), 'articles', has_article: true, is_once: true ),
			new PublicEvent( 'correction_published', __( 'A correction was published', 'pressylo' ), 'articles', has_article: true ),
			new PublicEvent( 'breaking_news_published', __( 'Breaking news was published', 'pressylo' ), 'articles', has_article: true, is_once: true ),
			new PublicEvent( 'publishing_failed', __( 'A planned article did not appear', 'pressylo' ), 'articles', has_article: true )
		);
		$registries->actions->add_classes(
			$container,
			ListArticles::class,
			GetArticle::class,
			CreateArticle::class,
			UpdateArticle::class,
			AutosaveArticle::class,
			DuplicateArticle::class,
			LockArticle::class,
			ReleaseArticleLock::class,
			ListRevisions::class,
			CompareRevisions::class,
			RestoreRevision::class,
			PublishArticle::class,
			PublishBreakingNews::class,
			ScheduleArticle::class,
			UnpublishArticle::class,
			MarkArticleAsReviewed::class,
			ListCorrections::class,
			PublishCorrection::class,
			RetractArticle::class,
			ListPreviewLinks::class,
			CreatePreviewLink::class,
			RevokePreviewLink::class,
			TrashArticle::class,
			RestoreArticle::class,
			DeleteArticle::class,
			GetAddressSettings::class,
			UpdateAddressSettings::class,
			UpdatePageAddress::class
		);
	}

	/**
	 * Section above a section, 0 for none.
	 *
	 * @param int $id The section.
	 */
	private static function get_parent( int $id ): int {
		$section = get_term( $id, 'category' );
		return $section instanceof WP_Term ? $section->parent : 0;
	}

	/**
	 * Where an article belongs, for the history of a record.
	 *
	 * @param Container $container Services.
	 * @param int       $id        The article.
	 * @return array<string, int>|null
	 */
	private static function find_scope( Container $container, int $id ): ?array {
		$post = get_post( $id );
		return $post instanceof WP_Post && 'post' === $post->post_type ? ArticleAccess::get_record_scope( $container->get( ArticleRecords::class )->get( $post ) ) : null;
	}

	/**
	 * Articles from before Pressylo, or from an import that told nobody.
	 *
	 * @param Container $container Services.
	 */
	private static function find_old_articles( Container $container ): void {
		if ( $container->get( ArticleDetailsRepository::class )->find_without_details( PHP_INT_MAX, 1 ) ) {
			$container->get( JobRunner::class )->add_once( AddArticleDetailsJob::KEY );
		} else {
			AddArticleDetailsJob::remember_finished();
		}
	}
}
