<?php
/**
 * Takes a page out of the trash.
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
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It becomes a draft, so nothing is public by surprise.
 */
final class RestorePage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.restore_page',
			__( 'Take a page out of the trash', 'pressylo' ),
			__( 'Brings a page back from the trash as a draft.', 'pressylo' ),
			ActionEffect::Write,
			'manage_pages',
			InputFields::describe( array( 'page_id' => InputFields::id() ) ),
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
	 * @throws ActionException When it is not in the trash.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = get_post( $input['page_id'] );
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || 'trash' !== $post->post_status ) {
			throw ActionException::not_found();
		}
		if ( ! wp_untrash_post( $post->ID ) ) {
			throw new ActionException( 'not_saved', esc_html__( 'WordPress could not take this page out of the trash.', 'pressylo' ), 409 );
		}
		if ( 'draft' !== get_post_status( $post->ID ) ) {
			SitePages::save(
				array(
					'ID'          => $post->ID,
					'post_status' => 'draft',
				)
			);
		}
		$context->record_change( RecordChange::create( 'page', $post->ID, $post->post_title, array( 'status' => 'trash' ), array( 'status' => 'draft' ) ) );
		return SitePages::describe( SitePages::find( $post->ID ) );
	}
}
