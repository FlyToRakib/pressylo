<?php
/**
 * Connection for AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * People connect Claude, ChatGPT and other apps with their own account. The apps
 * speak MCP, the Model Context Protocol.
 */
final class McpModule extends Module {

	private const KEPT_DAYS = 90;

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'mcp';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'AI apps', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'People connect Claude, ChatGPT and other apps with their own account. Each change waits for a person.', 'pressylo' );
	}

	/**
	 * Off at first.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * It uses the tools of the assistant.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'ai' );
	}

	/**
	 * Its table.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array( new Migration( 'mcp_0001', array( 'mcp_connections' => McpConnectionRepository::get_table_definition() ) ) );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'pressylo_account_programs_ended', static fn( int $user_id ) => $container->get( McpConnectionRepository::class )->end_all( $user_id ) );
		add_filter( 'pressylo_audit_surface_name', static fn( string $name, string $surface, int $id ): string => Surface::Mcp->value === $surface ? (string) ( $container->get( McpConnectionRepository::class )->find( $id, AccessScope::everything() )['client_name'] ?? '' ) : $name, 10, 3 );
		add_action(
			'rest_api_init',
			static function () use ( $container ): void {
				$container->get( AiAppSignIn::class )->register();
				$container->get( AiAppRoutes::class )->register();
				$route = $GLOBALS['wp']->query_vars['rest_route'] ?? '';
				if ( ! is_string( $route ) || '' === $route || str_starts_with( $route, '/' . AiAppAddresses::REST_NAMESPACE . '/' . AiAppAddresses::ROUTE ) ) {
					$container->get( AiAppServer::class )->start();
				}
			}
		);
		add_action( 'parse_request', AiAppAddresses::answer_root( ... ), 5 );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'connect_ai_apps', __( 'Connect own AI apps', 'pressylo' ), 'mcp' ) );
		$registries->permissions->add( new Permission( 'publish_through_ai_apps', __( 'Let AI apps prepare publishing', 'pressylo' ), 'mcp' ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'mcp.connections',
				__( 'Ended connections of AI apps', 'pressylo' ),
				'mcp',
				self::KEPT_DAYS,
				static fn( string $before ): int => $container->get( McpConnectionRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( McpConnectionRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->actions->add_classes( $container, ListMcpConnections::class, EndMcpConnection::class, GetAppRequest::class, AllowApp::class );
	}
}
