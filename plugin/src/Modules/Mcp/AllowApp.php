<?php
/**
 * Lets an AI app work for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Access\Policy;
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
 * The app gets the rights of the person, without everything about accounts, keys and settings.
 */
final class AllowApp extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiAppRequests  $requests    Apps that wait.
	 * @param McpConnections $connections Makes the connection.
	 * @param Policy         $policy      Who may do what.
	 */
	public function __construct(
		private readonly AiAppRequests $requests,
		private readonly McpConnections $connections,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'mcp.allow_app',
			__( 'Connect an AI app', 'pressylo' ),
			__( 'The app can read what you can read, and prepare changes that you confirm.', 'pressylo' ),
			ActionEffect::Write,
			'connect_ai_apps',
			InputFields::describe(
				array(
					'request_id'      => InputFields::text( 32, 32 ),
					'may_save_drafts' => InputFields::flag(),
					'may_publish'     => InputFields::flag(),
				),
				array( 'request_id' )
			),
			InputFields::describe(
				array(
					'return_url' => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Security,
			is_interactive_only: true,
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the request is wrong or over.
	 */
	public function run( array $input, ActionContext $context ): array {
		$request              = $this->requests->get( $input['request_id'] );
		$may_publish          = $input['may_publish'] && $this->policy->can( $context->actor, 'publish_through_ai_apps' );
		list( $id, $code )    = $this->connections->allow( $request, $context->actor->user_id, $input['may_save_drafts'], $may_publish );
		$this->requests->forget( $input['request_id'] );
		$context->record_change(
			RecordChange::create(
				'mcp_connection',
				$id,
				$request['app']->name,
				array(),
				array(
					'host'            => $request['app']->host,
					'may_save_drafts' => $input['may_save_drafts'],
					'may_publish'     => $may_publish,
				)
			)
		);
		return array( 'return_url' => AiAppRequests::get_return_url( $request, array( 'code' => $code ) ) );
	}
}
