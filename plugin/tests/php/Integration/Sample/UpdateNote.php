<?php
/**
 * A change with a version.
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
 * Changes a note.
 */
final class UpdateNote extends Action {

	public function __construct( private readonly NoteRepository $notes ) {}

	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'sample.update_note',
			'Change note',
			'Changes a note.',
			ActionEffect::Write,
			'manage_notes',
			InputFields::describe(
				array(
					'id'           => InputFields::id(),
					'title'        => InputFields::text( 50, 1 ),
					'lock_version' => InputFields::id(),
				)
			),
			InputFields::describe( array() ),
			AuditGroup::Editorial
		);
	}

	public function run( array $input, ActionContext $context ): array {
		$this->notes->update( $input['id'], array( 'title' => $input['title'] ), $input['lock_version'] );
		return array();
	}
}
