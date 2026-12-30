<?php
/**
 * Initialize method handler for MCP requests.
 *
 * @package McpAdapter
 */

declare( strict_types=1 );

namespace Pressylo\Library\Mcp\Handlers\Initialize;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Pressylo\Library\Mcp\Core\McpRequestContext;
use Pressylo\Library\Mcp\Core\McpServer;
use Pressylo\Library\McpSchema\Record\InitializeRequest;
use Pressylo\Library\McpSchema\Record\InitializeResult;

/**
 * Handles the initialize MCP method.
 */
class InitializeHandler {
	/**
	 * The WordPress MCP instance.
	 *
	 * @var \Pressylo\Library\Mcp\Core\McpServer
	 */
	private McpServer $mcp;

	/**
	 * Constructor.
	 *
	 * @param \Pressylo\Library\Mcp\Core\McpServer $mcp The WordPress MCP instance.
	 */
	public function __construct( McpServer $mcp ) {
		$this->mcp = $mcp;
	}

	/**
	 * Handles the initialize request.
	 *
	 * @since 0.5.0
	 * @since 0.7.0 Accepts an exact validated request record and Core context.
	 *
	 * @param \Pressylo\Library\McpSchema\Record\InitializeRequest $request Validated request.
	 * @param \Pressylo\Library\Mcp\Core\McpRequestContext $request_context Exact request context.
	 *
	 * @return \Pressylo\Library\McpSchema\Record\InitializeResult Response with server capabilities and information.
	 */
	public function handle( InitializeRequest $request, McpRequestContext $request_context ): InitializeResult {
		unset( $request );
		$schema = $request_context->schema();
		$result = $schema->fromArray(
			InitializeResult::class,
			array(
				'protocolVersion' => $request_context->protocol_version(),
				'capabilities'    => array(
					'prompts'   => array( 'listChanged' => false ),
					'resources' => array(
						'subscribe'   => false,
						'listChanged' => false,
					),
					'tools'     => array( 'listChanged' => false ),
				),
				'serverInfo'      => array(
					'name'    => $this->mcp->get_server_name(),
					'version' => $this->mcp->get_server_version(),
				),
				'instructions'    => $this->mcp->get_server_description(),
			)
		);

		/**
		 * Filters the initialize response before returning to the client.
		 *
		 * Use this filter to modify server capabilities, instructions, or
		 * other initialization data dynamically. To modify the result, call
		 * `$result->jsonSerialize()`, change the data, and reconstruct it through
		 * the selected schema.
		 *
		 * @since 0.5.0
		 *
		 * @param \Pressylo\Library\McpSchema\Record\InitializeResult $result The initialize result record.
		 * @param \Pressylo\Library\Mcp\Core\McpServer                             $server The MCP server instance.
		 * @param \Pressylo\Library\McpSchema\Schema                                $schema Selected schema.
		 */
		return apply_filters( 'pressylo_mcp_initialize_response', $result, $this->mcp, $schema );
	}
}
