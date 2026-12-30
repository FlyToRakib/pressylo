<?php
/**
 * Lists keys.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Rest\ActionRoutes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All keys, and what a new one could do.
 */
final class ListApiKeys extends Action {

	/**
	 * What is needed.
	 *
	 * @param ApiKeys          $keys  Their rules.
	 * @param ApiKeyRepository $table All keys.
	 */
	public function __construct(
		private readonly ApiKeys $keys,
		private readonly ApiKeyRepository $table,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.list_api_keys',
			__( 'List API keys', 'pressylo' ),
			__( 'Lists the keys of programs, without the keys themselves.', 'pressylo' ),
			ActionEffect::Read,
			'manage_api',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'keys'        => InputFields::describe_list( ApiKeys::get_fields() ),
					'permissions' => InputFields::describe_list(
						array(
							'key'   => array( 'type' => 'string' ),
							'label' => array( 'type' => 'string' ),
						)
					),
					'address'     => array( 'type' => 'string' ),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is always about all of them.
		return array(
			'keys'        => array_map( ApiKeys::describe( ... ), $this->table->find_all() ),
			'permissions' => $this->keys->list_permissions( $context->actor ),
			'address'     => rest_url( ActionRoutes::REST_NAMESPACE ),
		);
	}
}
