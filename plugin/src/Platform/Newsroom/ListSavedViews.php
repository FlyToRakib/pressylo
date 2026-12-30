<?php
/**
 * Lists saved views.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Own views of a list and those that are shared with all.
 */
final class ListSavedViews extends Action {

	/**
	 * What is needed.
	 *
	 * @param SavedViewRepository $views Saved views.
	 */
	public function __construct( private readonly SavedViewRepository $views ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_saved_views',
			__( 'Show saved views', 'pressylo' ),
			__( 'Shows own and shared views of a list.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'screen' => self::get_screen_schema() ) ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'id'        => array( 'type' => 'integer' ),
							'name'      => array( 'type' => 'string' ),
							'filters'   => array(
								'type'                 => 'object',
								'additionalProperties' => array( 'type' => 'string' ),
							),
							'is_shared' => array( 'type' => 'boolean' ),
							'is_own'    => array( 'type' => 'boolean' ),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   The list.
	 * @param ActionContext        $context Who is asking.
	 * @return array{items: list<array<string, mixed>>}
	 */
	public function run( array $input, ActionContext $context ): array {
		$user_id = $context->actor->user_id;
		return array(
			'items' => array_map(
				static fn( array $view ): array => array(
					'id'        => $view['id'],
					'name'      => $view['name'],
					'filters'   => (object) $view['filters'],
					'is_shared' => $view['is_shared'],
					'is_own'    => $view['user_id'] === $user_id,
				),
				$this->views->get_for( $user_id, $input['screen'] )
			),
		);
	}

	/**
	 * Schema for the name of a list.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_screen_schema(): array {
		return array(
			'type'      => 'string',
			'pattern'   => '^[a-z][a-z0-9_.-]*$',
			'maxLength' => 60,
		);
	}
}
