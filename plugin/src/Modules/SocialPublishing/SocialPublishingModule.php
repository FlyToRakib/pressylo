<?php
/**
 * Social publishing.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Modules\Analytics\CampaignVisits;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Migration;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles go to Facebook, X, Telegram and LinkedIn.
 */
final class SocialPublishingModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'social_publishing';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Social publishing', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Posts articles on your Facebook page, X, Telegram and LinkedIn. You connect your own accounts. Some networks charge money.', 'pressylo' );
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
	 * The newspaper needs accounts first.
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
			new Migration( 'social_publishing_0001', array( 'social_posts' => SocialPostRepository::get_table_definition() ) ),
			new Migration( 'social_publishing_0002', array( 'social_posts' => SocialPostRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'pressylo_article_published', static fn( array $payload ) => $container->get( SocialPosts::class )->on_published( $payload['article_id'] ) );
		foreach ( array(
			'article_updated'      => 'headline',
			'correction_published' => 'correction',
			'article_retracted'    => 'withdrawn',
			'article_unpublished'  => 'withdrawn',
		) as $event => $reason ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( SocialPosts::class )->on_changed( $payload['article_id'], $reason ) );
		}
		add_action(
			'pressylo_visits_counted',
			static function ( array $visits ) use ( $container ): void {
				foreach ( CampaignVisits::count( $visits, SocialPosts::CAMPAIGN ) as $id => $count ) {
					$container->get( SocialPostRepository::class )->add( $id, 'visit_count', $count );
				}
			}
		);
		add_action(
			'deleted_post',
			static function ( int $id, WP_Post $post ) use ( $container ): void {
				if ( 'post' === $post->post_type ) {
					$container->get( SocialPostRepository::class )->forget_all( 'article_id', $id );
				}
			},
			10,
			2
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'publish_social', __( 'Post in social networks', 'pressylo' ), 'social_publishing' ) );
		$registries->background_jobs->add( $container->get( SendSocialPostsJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'social_publishing.send_due_posts', __( 'Send planned posts in time', 'pressylo' ), 'social_publishing', 'minute', static fn() => $container->get( SocialPosts::class )->run_minute() ) );
		$registries->health_checks->add( new HealthCheck( 'social_publishing.accounts', __( 'Accounts in social networks', 'pressylo' ), 'social_publishing', static fn(): array => $container->get( SocialAccounts::class )->find_problems() ) );
		$registries->automation_steps->add( $container->get( CreateSocialPostStep::class ) );
		$registries->notification_types->add( $container->get( SocialPostFailed::class ), $container->get( SocialPostOutdated::class ) );
		$registries->actions->add_classes(
			$container,
			ListConnectedAccounts::class,
			ConnectAccount::class,
			FinishAccountSignIn::class,
			UpdateConnectedAccount::class,
			DisconnectAccount::class,
			ListSocialPosts::class,
			PublishSocialPost::class,
			PreviewSocialPost::class,
			ScheduleSocialPost::class,
			RetrySocialPost::class,
			CancelSocialPost::class
		);
	}
}
