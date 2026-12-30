<?php
/**
 * Changes a section.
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
 * What is not sent stays as it is.
 */
final class UpdateSection extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.update_section',
			__( 'Change a section', 'pressylo' ),
			__( 'Changes name, address, description or place of a section.', 'pressylo' ),
			ActionEffect::Write,
			'manage_sections',
			InputFields::describe( array( 'section_id' => InputFields::id() ) + Terms::get_input_fields( true ), array( 'section_id' ) ),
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
		if ( ! $context->scope->is_everything && ( ! $context->scope->contains( array( 'section' => $input['section_id'] ) ) || ( isset( $input['parent_id'] ) && ! $context->scope->contains( array( 'section' => $input['parent_id'] ) ) ) ) ) {
			throw ActionException::permission_denied();
		}
		list( $term, $change ) = Terms::save( Terms::SECTION, $input, Terms::find( Terms::SECTION, $input['section_id'] ) );
		if ( $change->changes ) {
			$context->record_change( $change );
			$context->raise_event( 'section_updated', array( 'section_id' => $term->term_id ) );
		}
		return Terms::describe( $term );
	}
}
