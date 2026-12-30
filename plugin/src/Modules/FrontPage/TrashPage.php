<?php
/**
 * Action "front_page.trash_page".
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
 * WordPress keeps it for some time.
 */
final class TrashPage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.trash_page',
			__( 'Move a page to the trash', 'pressylo' ),
			__( 'Moves a page to the trash. Readers do not see it any more.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_pages',
			InputFields::describe(
				array(
					'page_id' => InputFields::id(),
					'version' => InputFields::id( 0 ),
				)
			),
			InputFields::describe( array( 'page_id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the website needs this page.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = SitePages::find_version( $input['page_id'], $input['version'] );
		if ( '' !== SitePages::describe( $post, false )['role'] ) {
			throw new ActionException( 'in_use', esc_html__( 'The website needs this page. Please choose another one for its task first.', 'pressylo' ), 409 );
		}
		$url = (string) get_permalink( $post );
		if ( ! wp_trash_post( $post->ID ) ) {
			throw new ActionException( 'not_saved', esc_html__( 'WordPress could not move this page to the trash.', 'pressylo' ), 409 );
		}
		$context->record_change( RecordChange::create( 'page', $post->ID, $post->post_title, array( 'status' => $post->post_status ), array( 'status' => 'trash' ) ) );
		$context->raise_event(
			'page_unpublished',
			array(
				'page_id' => $post->ID,
				'url'     => $url,
			)
		);
		return array( 'page_id' => $post->ID );
	}
}
