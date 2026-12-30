<?php
/**
 * Tells which AI app wants to connect.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the page where the person decides.
 */
final class GetAppRequest extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiAppRequests $requests Apps that wait.
	 * @param Policy        $policy   Who may do what.
	 */
	public function __construct(
		private readonly AiAppRequests $requests,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'mcp.get_app_request',
			__( 'See what an AI app wants', 'pressylo' ),
			__( 'Which app wants to connect, and where it sends you afterwards.', 'pressylo' ),
			ActionEffect::Read,
			'connect_ai_apps',
			InputFields::describe(
				array(
					'request_id' => InputFields::text( 32, 32 ),
				)
			),
			InputFields::describe(
				array(
					'name'                 => array( 'type' => 'string' ),
					'host'                 => array( 'type' => 'string' ),
					'return_host'          => array( 'type' => 'string' ),
					'is_known_website'     => InputFields::flag(),
					'can_allow_publishing' => InputFields::flag(),
					'refuse_url'           => array( 'type' => 'string' ),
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
	 * @throws ActionException When the request is wrong or over.
	 */
	public function run( array $input, ActionContext $context ): array {
		$request = $this->requests->get( $input['request_id'] );
		return array(
			'name'                 => $request['app']->name,
			'host'                 => $request['app']->host,
			'return_host'          => (string) wp_parse_url( $request['redirect_uri'], PHP_URL_HOST ),
			'is_known_website'     => '' !== $request['app']->host,
			'can_allow_publishing' => $this->policy->can( $context->actor, 'publish_through_ai_apps' ),
			'refuse_url'           => AiAppRequests::get_return_url( $request, array( 'error' => 'access_denied' ) ),
		);
	}
}
