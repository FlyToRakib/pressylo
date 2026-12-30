<?php
/**
 * Show robots that visit websites.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class ListRobots extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.list_robots',
			__( 'Show robots', 'pressylo' ),
			__( 'Lists known robots of search engines and AI services with their purpose and official description.', 'pressylo' ),
			ActionEffect::Read,
			'manage_search_access',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'robots' => InputFields::describe_list(
						array(
							'name'       => array( 'type' => 'string' ),
							'purpose'    => array( 'type' => 'string' ),
							'owner'      => array( 'type' => 'string' ),
							'url'        => array( 'type' => 'string' ),
							'may_ignore' => array( 'type' => 'boolean' ),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The list is the same for all.
		return array( 'robots' => RobotCatalog::describe() );
	}
}
