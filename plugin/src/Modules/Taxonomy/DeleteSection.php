<?php
/**
 * Deletes a section.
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
 * Its articles move to another section, so none is left without one.
 */
final class DeleteSection extends Action {

	/**
	 * What is needed.
	 *
	 * @param TermRemoval $removal Moves the articles.
	 */
	public function __construct( private readonly TermRemoval $removal ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.delete_section',
			__( 'Delete a section', 'pressylo' ),
			__( 'Deletes a section. Its articles move to another section.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_sections',
			InputFields::describe(
				array(
					'section_id'     => InputFields::id(),
					'replacement_id' => InputFields::id(),
				)
			),
			InputFields::describe( array( 'is_started' => array( 'type' => 'boolean' ) ) ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! $context->scope->contains( array( 'section' => $input['section_id'] ) ) || ! $context->scope->contains( array( 'section' => $input['replacement_id'] ) ) ) {
			throw ActionException::permission_denied();
		}
		$section = Terms::find( Terms::SECTION, $input['section_id'] );
		if ( (int) get_option( 'default_category' ) === $section->term_id ) {
			throw new ActionException( 'default_section', esc_html__( 'This is the section for articles without a section. It cannot be deleted.', 'pressylo' ), 409 );
		}
		$this->removal->start( $section, Terms::find( Terms::SECTION, $input['replacement_id'] ), $context );
		return array( 'is_started' => true );
	}
}
