<?php
/**
 * An action from two functions.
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
use Pressylo\Platform\Audit\RecordChange;
use RuntimeException;

/**
 * Adds a note.
 */
final class CreateNote extends Action {

	public function __construct( private readonly NoteRepository $notes ) {}

	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'sample.create_note',
			'Create note',
			'Creates a note.',
			ActionEffect::Write,
			'manage_notes',
			InputFields::describe(
				array(
					'section_id' => InputFields::id(),
					'title'      => InputFields::text( 50, 1 ),
					'links'      => array(
						'type'    => 'array',
						'default' => array(),
						'items'   => InputFields::describe( array( 'label' => InputFields::text( 5, 1 ) ) ),
					),
				),
				array( 'section_id', 'title' )
			),
			InputFields::describe( array( 'id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial
		);
	}

	public function run( array $input, ActionContext $context ): array {
		$values = array(
			'section_id' => $input['section_id'],
			'title'      => $input['title'],
		);
		$id     = $this->notes->insert( $values, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'note', $id, $input['title'], array(), $values ) );
		$context->raise_event( 'sample_note_created', array( 'note_id' => $id ) );
		if ( 'fail' === $input['title'] ) {
			throw new RuntimeException( 'secret detail' );
		}
		return array( 'id' => $id );
	}
}
