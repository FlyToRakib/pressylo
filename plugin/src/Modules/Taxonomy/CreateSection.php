<?php
/**
 * Makes a section.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Somebody who is limited to some sections can make new ones below them.
 */
final class CreateSection extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.create_section',
			__( 'Create a section', 'pressylo' ),
			__( 'Makes a new section, also below another one.', 'pressylo' ),
			ActionEffect::Write,
			'manage_sections',
			InputFields::describe( Terms::get_input_fields( true ), array( 'name' ) ),
			InputFields::describe( Terms::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it lies outside of the person's sections.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! $context->scope->is_everything && ! $context->scope->contains( array( 'section' => $input['parent_id'] ?? 0 ) ) ) {
			throw ActionException::permission_denied();
		}
		list( $term, $change ) = Terms::save( Terms::SECTION, $input );
		$context->record_change( $change );
		$context->raise_event( 'section_created', array( 'section_id' => $term->term_id ) );
		return Terms::describe( $term );
	}
}
