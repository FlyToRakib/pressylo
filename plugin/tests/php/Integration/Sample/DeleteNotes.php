<?php
/**
 * An action for a person who has just confirmed who they are.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

/**
 * Removes all notes.
 */
final class DeleteNotes extends Action {

	protected function define(): ActionDefinition {
		return new ActionDefinition( 'sample.delete_notes', 'Delete notes', 'Deletes all notes.', ActionEffect::Destructive, 'manage_notes', InputFields::describe( array() ), InputFields::describe( array() ), AuditGroup::Administration, needs_step_up: true, is_interactive_only: true );
	}

	public function run( array $input, ActionContext $context ): array {
		return array();
	}
}
