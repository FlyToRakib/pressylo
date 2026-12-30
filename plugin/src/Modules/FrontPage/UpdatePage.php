<?php
/**
 * Action "front_page.update_page".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A public page changes at once.
 */
final class UpdatePage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.update_page',
			__( 'Change a page', 'pressylo' ),
			__( 'Changes title, text, address or place of a page. A public page changes at once for readers.', 'pressylo' ),
			ActionEffect::Write,
			'manage_pages',
			InputFields::describe(
				array(
					'page_id' => InputFields::id(),
					'version' => InputFields::id( 0 ),
				) + InputFields::make_optional( SitePages::get_input_fields() ),
				array( 'page_id', 'version' )
			),
			InputFields::describe( SitePages::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = SitePages::find_version( $input['page_id'], $input['version'] );
		$values = SitePages::read( $input, $before->ID );
		if ( '' === ( $values['post_title'] ?? $before->post_title ) ) {
			throw ActionException::invalid_input( array( 'title' => esc_html__( 'Please give it a title.', 'pressylo' ) ) );
		}
		$post = SitePages::save( array( 'ID' => $before->ID ) + $values );
		$context->record_change( RecordChange::create( 'page', $post->ID, $post->post_title, array_intersect_key( $before->to_array(), $values ), array_intersect_key( $post->to_array(), $values ) ) );
		$context->raise_event( 'page_updated', array( 'page_id' => $post->ID ) );
		return SitePages::describe( $post );
	}
}
