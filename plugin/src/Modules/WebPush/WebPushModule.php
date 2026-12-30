<?php
/**
 * The module for push messages to readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RetentionRule;
use Pressylo\Modules\Analytics\CampaignVisits;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Straight from this website to the browser. No other company in between
 * except the push service of the browser itself.
 */
final class WebPushModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'web_push';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Push messages', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Readers get breaking news and new articles on their phone, without an app and without an account.', 'pressylo' );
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
	 * Its tables. The one for devices belongs to the fixed base.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'web_push_0001',
				array(
					'push_messages'            => PushMessageRepository::get_table_definition(),
					'push_subscription_topics' => ReaderDeviceRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$container->get( PushButtons::class )->start();
		add_action( 'pressylo_article_published', static fn( array $payload ) => $container->get( ReaderPush::class )->on_published( $payload['article_id'] ) );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( PushMessageRepository::class )->forget_article( $id ) );
		add_action(
			'delete_term',
			static function ( int $id, int $tt_id, string $taxonomy ) use ( $container ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress decides their order.
				if ( in_array( $taxonomy, array( Terms::SECTION, Terms::TOPIC ), true ) ) {
					$container->get( ReaderDeviceRepository::class )->forget_topic( array( 'section', 'topic' ), $id );
				}
			},
			10,
			3
		);
		add_action(
			'pressylo_visits_counted',
			static function ( array $visits ) use ( $container ): void {
				foreach ( CampaignVisits::count( $visits, ReaderPush::CAMPAIGN ) as $id => $count ) {
					$container->get( PushMessageRepository::class )->add( $id, 'click_count', $count );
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
		$registries->permissions->add( new Permission( 'manage_push', __( 'Send push messages to readers', 'pressylo' ), 'web_push' ) );
		$registries->settings_sections->add( ReaderPushSettings::describe_section() );
		$registries->background_jobs->add( $container->get( SendReaderPushJob::class ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'web_push.devices',
				__( 'Devices of readers that were not used', 'pressylo' ),
				'web_push',
				365,
				static fn( string $before ): int => $container->get( ReaderDeviceRepository::class )->count_unused( $before ),
				static fn( string $before, int $most ): int => $container->get( ReaderDeviceRepository::class )->delete_unused( $before, $most )
			),
			new RetentionRule(
				'web_push.messages',
				__( 'Sent push messages', 'pressylo' ),
				'web_push',
				396,
				static fn( string $before ): int => $container->get( PushMessageRepository::class )->count_older( $before ),
				static fn( string $before, int $most ): int => $container->get( PushMessageRepository::class )->delete_older( $before, $most )
			)
		);
		$registries->automation_steps->add( $container->get( SendPushStep::class ) );
		$registries->actions->add_classes(
			$container,
			SubscribeToPush::class,
			UnsubscribeFromPush::class,
			ListPushMessages::class,
			GetPushAudience::class,
			SendPushMessage::class
		);
	}
}
