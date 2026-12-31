<?php
/**
 * Module: reader accounts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecurringTask;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free accounts for readers.
 */
final class ReadersModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'readers';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Reader accounts', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Readers make a free account, save articles and follow sections, topics and authors.', 'pressylo' );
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
	 * Off until the owner wants it.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'readers_0001',
				array(
					'readers'        => ReaderRepository::get_table_definition(),
					'saved_articles' => SavedArticleRepository::get_table_definition(),
					'reader_follows' => ReaderFollowRepository::get_table_definition(),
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
		return array( ReadersPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$readers = static fn(): Readers => $container->get( Readers::class );
		$home    = static fn(): string => $container->get( PublicPages::class )->get_url( ReadersPage::KEY );
		add_action( 'add_user_role', static fn( int $id, string $role ) => $readers()->follow_role( $id, $role, true ), 10, 2 );
		add_action( 'remove_user_role', static fn( int $id, string $role ) => $readers()->follow_role( $id, $role, false ), 10, 2 );
		add_action( 'after_password_reset', static fn( WP_User $user ) => $readers()->confirm( $user->ID ) );
		add_action( 'deleted_user', static fn( int $id ) => $readers()->forget( $id ) );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( SavedArticleRepository::class )->forget( 'article_id', $id ) );
		add_action(
			'delete_term',
			static function ( int $id, int $tt_id, string $taxonomy ) use ( $container ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress decides their order.
				if ( in_array( $taxonomy, array( Terms::SECTION, Terms::TOPIC ), true ) ) {
					$container->get( ReaderFollowRepository::class )->forget_item( array( 'section', 'topic' ), $id );
				}
			},
			10,
			3
		);
		add_action( 'pressylo_account_panel', static fn() => $container->get( ReadersPage::class )->print_panel() );
		add_action(
			'template_redirect',
			static function () use ( $container ): void {
				if ( is_404() ) {
					$container->get( ReadersPage::class )->forward();
				}
			},
			4
		);
		add_filter( 'pressylo_reader_home', $home );
		add_filter( 'show_admin_bar', static fn( mixed $is_shown ): bool => (bool) $is_shown && ! Readers::is_reader( wp_get_current_user() ) );
		add_action(
			'admin_init',
			static function () use ( $home ): void {
				if ( ! wp_doing_ajax() && Readers::is_reader( wp_get_current_user() ) ) {
					wp_safe_redirect( $home(), 302, 'Pressylo' );
					exit;
				}
			}
		);
		add_action(
			'login_form_register',
			static function () use ( $home ): void {
				wp_safe_redirect( $home(), 302, 'Pressylo' );
				exit;
			}
		);
		add_filter( 'comment_form_defaults', static fn( array $words ): array => array( 'must_log_in' => $container->get( ReadersPage::class )->write_sign_in_hint() ) + $words );
		$container->get( ReaderMarks::class )->start();
		$container->get( ReaderPrivacy::class )->start();
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_readers', __( 'Look after reader accounts', 'pressylo' ), 'readers' ) );
		$registries->settings_sections->add( ReaderSettings::describe_section() );
		$registries->background_jobs->add( $container->get( DeleteReadersJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'readers.delete_unconfirmed', __( 'Remove accounts that nobody confirmed', 'pressylo' ), 'readers', 'day', static fn() => $container->get( JobRunner::class )->add_once( DeleteReadersJob::KEY ) ) );
		$registries->public_events->add( new PublicEvent( 'reader_registered', __( 'A reader has made an account', 'pressylo' ), 'readers', false, false ) );
		$registries->email_texts->add( ChangeOwnReaderEmail::get_text() );
		$registries->actions->add_classes(
			$container,
			RegisterReader::class,
			UpdateOwnMessageChoice::class,
			GetOwnReaderAccount::class,
			UpdateOwnReaderAccount::class,
			ChangeOwnReaderEmail::class,
			ConfirmReaderEmail::class,
			DeleteOwnReaderAccount::class,
			ListSavedArticles::class,
			SaveArticle::class,
			UnsaveArticle::class,
			ListFollowedArticles::class,
			FollowItem::class,
			UnfollowItem::class,
			ListReaders::class,
			GetReaderNumbers::class,
			SuspendReader::class,
			ReactivateReader::class,
			DeleteReader::class
		);
	}
}
