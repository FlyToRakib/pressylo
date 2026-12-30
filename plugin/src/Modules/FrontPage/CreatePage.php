<?php
/**
 * Action "front_page.create_page".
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
 * As a draft.
 */
final class CreatePage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.create_page',
			__( 'Create a page', 'pressylo' ),
			__( 'Creates a page such as "About us" as a draft.', 'pressylo' ),
			ActionEffect::Write,
			'manage_pages',
			InputFields::describe( SitePages::get_input_fields(), array( 'title' ) ),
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
		$values = SitePages::read( $input );
		if ( '' === $values['post_title'] ) {
			throw ActionException::invalid_input( array( 'title' => esc_html__( 'Please give it a title.', 'pressylo' ) ) );
		}
		$post = SitePages::save(
			$values + array(
				'post_status' => 'draft',
				'post_author' => $context->actor->user_id,
			)
		);
		$context->record_change( RecordChange::create( 'page', $post->ID, $post->post_title, array(), array( 'title' => $post->post_title ) ) );
		return SitePages::describe( $post );
	}
}
