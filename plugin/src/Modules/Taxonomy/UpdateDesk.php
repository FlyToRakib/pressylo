<?php
/**
 * Changes a desk.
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
 * Somebody who saves an old version is told so.
 */
final class UpdateDesk extends Action {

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
			'taxonomy.update_desk',
			__( 'Change a desk', 'pressylo' ),
			__( 'Changes name, people and sections of a desk. All fields are replaced.', 'pressylo' ),
			ActionEffect::Write,
			'manage_desks',
			InputFields::describe(
				array(
					'desk_id' => InputFields::id(),
					'version' => InputFields::id(),
				) + Desks::get_input_fields(),
				array( 'desk_id', 'version', 'name' )
			),
			InputFields::describe( Desks::get_fields() ),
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
		list( $desk, $change ) = $this->desks->save( $input, $context->actor->user_id, $this->desks->find( $input['desk_id'] ) );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return $desk;
	}
}
