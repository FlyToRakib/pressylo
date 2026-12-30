<?php
/**
 * System method handlers for MCP requests.
 *
 * @package McpAdapter
 */

declare( strict_types=1 );

namespace Pressylo\Library\Mcp\Handlers\System;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Pressylo\Library\Mcp\Core\McpRequestContext;
use Pressylo\Library\McpSchema\Record\PingRequest;

/**
 * Handles system-related MCP methods.
 */
class SystemHandler {
	/**
	 * Handles the ping request.
	 *
	 * @param \Pressylo\Library\McpSchema\Record\PingRequest $request Validated request.
	 * @param \Pressylo\Library\Mcp\Core\McpRequestContext $request_context Exact request context.
	 * @return array<string, mixed> Logical empty result.
	 * @since 0.7.0
	 */
	public function ping( PingRequest $request, McpRequestContext $request_context ): array {
		unset( $request, $request_context );
		return array();
	}
}
