<?php
/**
 * Ends the connection of an AI app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It stops at once.
 */
final class EndMcpConnection extends Action {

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
			'mcp.end_mcp_connection',
			__( 'End the connection of an AI app', 'pressylo' ),
			__( 'The app can do nothing any more.', 'pressylo' ),
			ActionEffect::Write,
			'connect_ai_apps',
			InputFields::describe(
				array(
					'connection_id' => InputFields::id(),
				)
			),
			InputFields::describe(
				array(
					'is_ended' => InputFields::flag(),
				)
			),
			AuditGroup::Security,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such connection.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->connections->find( $input['connection_id'], AccessScope::everything() );
		if ( ! $row || $row['user_id'] !== $context->actor->user_id ) {
			throw ActionException::not_found();
		}
		$this->connections->end( $row['id'] );
		$context->record_change( RecordChange::create( 'mcp_connection', $row['id'], $row['client_name'], array( 'is_active' => null === $row['revoked_at'] ), array( 'is_active' => false ) ) );
		return array( 'is_ended' => true );
	}
}
