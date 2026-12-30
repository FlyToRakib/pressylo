<?php
/**
 * A list.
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
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;

/**
 * Lists notes.
 */
final class ListNotes extends Action {

	public function __construct( private readonly NoteRepository $notes ) {}

	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'sample.list_notes',
			'Show notes',
			'Lists notes.',
			ActionEffect::Read,
			'manage_notes',
			array(
				'type'       => 'object',
				'properties' => ListQuery::get_schema_fields( array( 'section_id' => InputFields::id() ), array( '-id', 'id', 'title' ) ),
			),
			ListPage::get_schema(
				InputFields::describe(
					array(
						'id'    => array( 'type' => 'integer' ),
						'title' => array( 'type' => 'string' ),
					)
				)
			)
		);
	}

	public function run( array $input, ActionContext $context ): array {
		return $this->notes->list( $context->scope, ListQuery::from_input( $input ) )->to_output(
			static fn( array $note ): array => array(
				'id'    => $note['id'],
				'title' => $note['title'],
			)
		);
	}
}
