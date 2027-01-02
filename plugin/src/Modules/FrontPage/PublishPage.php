<?php
/**
 * Action "front_page.publish_page".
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
 * For readers, at once.
 */
final class PublishPage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.publish_page',
			__( 'Publish a page', 'pressylo' ),
			__( 'Shows a page to readers.', 'pressylo' ),
			ActionEffect::Write,
			'manage_pages',
			InputFields::describe(
				array(
					'page_id' => InputFields::id(),
					'version' => InputFields::id( 0 ),
				)
			),
			InputFields::describe( SitePages::get_fields() ),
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
	 * @throws ActionException When it is public already.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = SitePages::find_version( $input['page_id'], $input['version'] );
		if ( 'publish' === $post->post_status ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This page is already public.', 'pressylo' ), 409 );
		}
		$before = $post->post_status;
		// WordPress would plan a page with a day in the future again.
		$today = 'future' !== $before ? array() : array(
			'edit_date'     => true,
			'post_date'     => current_time( 'mysql' ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s' ),
		);
		$post  = SitePages::save(
			array(
				'ID'          => $post->ID,
				'post_status' => 'publish',
			) + $today
		);
		$context->record_change( RecordChange::create( 'page', $post->ID, $post->post_title, array( 'status' => $before ), array( 'status' => 'publish' ) ) );
		$context->raise_event( 'page_published', array( 'page_id' => $post->ID ) );
		return SitePages::describe( $post );
	}
}
