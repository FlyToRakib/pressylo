<?php
/**
 * Deletes a desk.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * People whose role is limited to this desk see nothing with that role any more.
 */
final class DeleteDesk extends Action {

	/**
	 * What is needed.
	 *
	 * @param Desks $desks Reads and saves desks.
	 */
	public function __construct( private readonly Desks $desks ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.delete_desk',
			__( 'Delete a desk', 'pressylo' ),
			__( 'Deletes a desk. Its people and articles stay.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_desks',
			InputFields::describe( array( 'desk_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_deleted' => array( 'type' => 'boolean' ) ) ),
			AuditGroup::Administration,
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
	public function run( array $input, ActionContext $context ): array {
		$context->record_change( $this->desks->delete( $this->desks->find( $input['desk_id'] ) ) );
		return array( 'is_deleted' => true );
	}
}
