<?php
/**
 * Shows what waits for the person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every module can add its own kind of work.
 */
final class ListInboxItems extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All kinds of work.
	 */
	public function __construct( private readonly ExtensionRegistries $registries ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.list_inbox_items',
			__( 'Show the Inbox', 'pressylo' ),
			__( 'Lists everything that waits for the person: approvals, returned articles, suggested changes, assignments and pitches.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'groups' => InputFields::describe_list(
						array(
							'key'   => array( 'type' => 'string' ),
							'label' => array( 'type' => 'string' ),
							'count' => array( 'type' => 'integer' ),
							'items' => InputFields::describe_list(
								array(
									'record_id'   => array( 'type' => 'integer' ),
									'title'       => array( 'type' => 'string' ),
									'path'        => array( 'type' => 'string' ),
									'waits_since' => array( 'type' => 'string' ),
									'version'     => array( 'type' => 'integer' ),
									'note'        => array( 'type' => 'string' ),
									'person_name' => array( 'type' => 'string' ),
									'due_at'      => array( 'type' => 'string' ),
									'stage'       => array( 'type' => 'string' ),
								)
							),
						)
					),
				)
			),
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$groups = array();
		foreach ( $this->registries->inbox_sources->get_all() as $source ) {
			$items = $source->list( $context->actor, 50 );
			if ( $items ) {
				$groups[] = array(
					'key'   => $source->get_key(),
					'label' => $source->get_label(),
					'count' => count( $items ) < 50 ? count( $items ) : $source->count( $context->actor ),
					'items' => array_map( get_object_vars( ... ), $items ),
				);
			}
		}
		return array( 'groups' => $groups );
	}
}
