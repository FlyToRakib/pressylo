<?php
/**
 * API and webhooks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Other programs read and write with keys, and are told what happens.
 */
final class ApiModule extends Module {

	private const DELIVERY_DAYS = 30;

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'api';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'API and webhooks', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Connect apps, Zapier, Make, n8n or a print system. Programs get their own keys.', 'pressylo' );
	}

	/**
	 * Off at first.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * It stands on the articles.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles', 'front_page' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'api_0001',
				array(
					'api_keys'           => ApiKeyRepository::get_table_definition(),
					'webhooks'           => WebhookRepository::get_table_definition(),
					'webhook_deliveries' => WebhookDeliveryRepository::get_table_definition(),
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
		add_action( 'pressylo_account_programs_ended', static fn( int $user_id ) => $container->get( ApiKeyRepository::class )->end_all( $user_id ) );
		add_filter( 'pressylo_audit_surface_name', static fn( string $name, string $surface, int $id ): string => Surface::Api->value === $surface ? (string) ( $container->get( ApiKeyRepository::class )->find( $id, AccessScope::everything() )['name'] ?? '' ) : $name, 10, 3 );
		add_action(
			'rest_api_init',
			static function () use ( $container ): void {
				$container->get( KeySignIn::class )->register();
				$container->get( PublicRoutes::class )->register();
			}
		);
		add_action(
			Events::ALL,
			static function ( string $event, array $payload ) use ( $container ): void {
				if ( Webhooks::is_used( $event ) ) {
					$container->get( Webhooks::class )->on_event( $event, $payload );
				}
			},
			30,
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
		$registries->permissions->add( new Permission( 'manage_api', __( 'Look after API keys and webhooks', 'pressylo' ), 'api' ) );
		$registries->record_types->add( new RecordType( 'webhook', __( 'Webhooks', 'pressylo' ), 'api', 'manage_api' ) );
		$registries->settings_sections->add( ApiSettings::describe_section() );
		$registries->background_jobs->add( $container->get( SendWebhooksJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'api.send_due_webhooks', __( 'Try webhooks again', 'pressylo' ), 'api', 'minute', static fn() => $container->get( WebhookSender::class )->run_minute() ) );
		$registries->notification_types->add( $container->get( WebhookFailed::class ) );
		$registries->automation_steps->add( $container->get( CallWebhook::class ) );
		$registries->encrypted_tables->add(
			new EncryptedTable(
				'webhooks',
				__( 'Webhooks', 'pressylo' ),
				'api',
				array(
					'secret_encrypted'     => Webhooks::PURPOSE,
					'old_secret_encrypted' => Webhooks::PURPOSE,
				)
			)
		);
		$registries->retention_rules->add(
			new RetentionRule(
				'api.webhook_deliveries',
				__( 'Messages of webhooks', 'pressylo' ),
				'api',
				self::DELIVERY_DAYS,
				static fn( string $before ): int => $container->get( WebhookDeliveryRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( WebhookDeliveryRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->actions->add_classes(
			$container,
			ListApiKeys::class,
			CreateApiKey::class,
			RevokeApiKey::class,
			ListApiActions::class,
			ListWebhooks::class,
			CreateWebhook::class,
			UpdateWebhook::class,
			RenewWebhookSecret::class,
			DeleteWebhook::class,
			TestWebhook::class,
			ListWebhookDeliveries::class,
			ResendWebhookDelivery::class
		);
	}
}
