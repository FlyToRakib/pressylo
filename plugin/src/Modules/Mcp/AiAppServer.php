<?php
/**
 * The server that AI apps talk to.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Library\Mcp\Core\McpServer;
use Pressylo\Library\Mcp\Domain\Tools\McpTool;
use Pressylo\Library\Mcp\Transport\HttpTransport;
use Pressylo\Modules\Ai\ActionTools;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Rest\RequestCaller;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only class that knows the MCP library of WordPress. It gets four tools and
 * nothing else: no lists of posts, no settings, no abilities of other plugins.
 */
final class AiAppServer {

	/**
	 * What is needed.
	 *
	 * @param ActionTools   $tools    What apps can do.
	 * @param AiAppSignIn   $sign_in  Which app is asking.
	 * @param RequestCaller $caller   For which person.
	 * @param AuditLog      $audit    Remembers what apps have done.
	 * @param Database      $database Saves it.
	 */
	public function __construct(
		private readonly ActionTools $tools,
		private readonly AiAppSignIn $sign_in,
		private readonly RequestCaller $caller,
		private readonly AuditLog $audit,
		private readonly Database $database,
	) {
	}

	/**
	 * Adds the route of the server.
	 */
	public function start(): void {
		$tools = array();
		foreach ( ActionTools::get_all() as $tool ) {
			$tools[] = McpTool::fromArray(
				array(
					'name'        => $tool->name,
					'description' => $tool->description,
					'inputSchema' => $tool->schema,
					'annotations' => array(
						'readOnlyHint'    => 'prepare_change' !== $tool->name,
						'destructiveHint' => false,
						'openWorldHint'   => false,
					),
					'permission'  => static fn(): bool => true,
					'handler'     => fn( mixed $input ): array|WP_Error => $this->use( $tool->name, is_array( $input ) ? $input : array() ),
				)
			);
		}
		new McpServer(
			'pressylo',
			AiAppAddresses::REST_NAMESPACE,
			AiAppAddresses::ROUTE,
			'Pressylo',
			'The newsroom of a newspaper. Search with find_actions, read with read_data, and prepare changes with prepare_change. A person confirms each change in the Newsroom.',
			PRESSYLO_VERSION,
			array( HttpTransport::class ),
			null,
			null,
			array_values( array_filter( $tools, static fn( McpTool|WP_Error $tool ): bool => $tool instanceof McpTool ) ),
			array(),
			array(),
			fn(): bool => null !== $this->sign_in->get_connection()
		);
	}

	/**
	 * Uses a tool for the app that asks.
	 *
	 * @param string               $name  Name of the tool.
	 * @param array<string, mixed> $input What the app has sent.
	 * @return array<string, mixed>|WP_Error
	 */
	private function use( string $name, array $input ): array|WP_Error {
		$connection = $this->sign_in->get_connection();
		if ( ! $connection ) {
			return new WP_Error( 'sign_in_required', 'Please connect again.' );
		}
		$actor = $this->caller->get();
		try {
			$result = $this->tools->use( $name, $input, $actor, 'app', $connection['client_name'], $connection['may_save_drafts'] );
		} catch ( ActionException $error ) {
			return new WP_Error( $error->error_code, $error->getMessage() . self::describe_fields( $error ) );
		}
		$action = is_string( $input['action'] ?? null ) ? $input['action'] : '';
		if ( '' !== $action ) {
			$this->database->run_transaction( fn() => $this->audit->add_entries( $actor, AuditGroup::Security, "mcp.{$name}", array( RecordChange::create( 'mcp_connection', $connection['id'], $connection['client_name'], array(), array( 'action' => $action ) ) ) ) );
		}
		return $result;
	}

	/**
	 * What is wrong with the input, so the app can repair it.
	 *
	 * @param ActionException $error What went wrong.
	 */
	private static function describe_fields( ActionException $error ): string {
		$fields = $error->details['field_errors'] ?? array();
		return $fields ? ' ' . wp_json_encode( $fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
	}
}
