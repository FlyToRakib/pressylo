<?php
/**
 * Lists connected AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody sees only their own.
 */
final class ListMcpConnections extends Action {

	/**
	 * What is needed.
	 *
	 * @param McpConnectionRepository $connections All connections.
	 */
	public function __construct( private readonly McpConnectionRepository $connections ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'mcp.list_mcp_connections',
			__( 'List connected AI apps', 'pressylo' ),
			__( 'Lists the AI apps that you have connected.', 'pressylo' ),
			ActionEffect::Read,
			'connect_ai_apps',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'connections' => InputFields::describe_list( McpConnections::get_fields() ),
					'address'     => array( 'type' => 'string' ),
					'can_connect' => InputFields::flag(),
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return array(
			'connections' => array_map( McpConnections::describe( ... ), $this->connections->find_active( $context->actor->user_id ) ),
			'address'     => AiAppAddresses::get_server_url(),
			// Apps can find their way only with nice addresses, and never without encryption.
			'can_connect' => NewsroomAddress::has_nice_addresses() && ( str_starts_with( AiAppAddresses::get_server_url(), 'https://' ) || 'production' !== wp_get_environment_type() ),
		);
	}
}
