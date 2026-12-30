<?php
/**
 * Saves a view of a list.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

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
 * Filters, columns and order of a list under a name.
 */
final class SaveView extends Action {

	/**
	 * What is needed.
	 *
	 * @param SavedViewRepository $views  Saved views.
	 * @param Policy              $policy Who may share.
	 */
	public function __construct(
		private readonly SavedViewRepository $views,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.save_view',
			__( 'Save a view', 'pressylo' ),
			__( 'Gives filters, columns and order of a list a name.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'screen'    => ListSavedViews::get_screen_schema(),
					'name'      => InputFields::text( 100, 1 ),
					'filters'   => array(
						'type'                 => 'object',
						'maxProperties'        => 30,
						'additionalProperties' => array(
							'type'      => 'string',
							'maxLength' => 500,
						),
					),
					'is_shared' => InputFields::flag(),
				),
				array( 'screen', 'name', 'filters' )
			),
			InputFields::describe( array( 'id' => array( 'type' => 'integer' ) ) ),
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   The view.
	 * @param ActionContext        $context Who is asking.
	 * @return array{id: int}
	 * @throws ActionException When it may not be shared, or there are too many.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user_id = $context->actor->user_id;
		if ( $input['is_shared'] && ! $this->policy->can( $context->actor, 'manage_settings' ) ) {
			throw ActionException::permission_denied();
		}
		if ( $this->views->count_own( $user_id ) >= SavedViewRepository::MOST_FOR_EACH ) {
			throw new ActionException( 'too_many_views', esc_html__( 'You have 50 saved views. Please delete one first.', 'pressylo' ), 409 );
		}
		return array(
			'id' => $this->views->insert(
				array(
					'user_id'    => $user_id,
					'screen'     => $input['screen'],
					'name'       => sanitize_text_field( $input['name'] ),
					'filters'    => (object) $input['filters'],
					'is_shared'  => $input['is_shared'],
					'created_at' => gmdate( 'Y-m-d H:i:s' ),
				)
			),
		);
	}
}
