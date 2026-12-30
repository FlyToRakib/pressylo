<?php
/**
 * Action: stop a post or take it away.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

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
 * A sent one is deleted in the network.
 */
final class CancelSocialPost extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialPosts $posts Stops it.
	 */
	public function __construct( private readonly SocialPosts $posts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.cancel_social_post',
			__( 'Stop a post or take it away', 'pressylo' ),
			__( 'Stops a planned post. A sent post is deleted in the network, if the network allows it.', 'pressylo' ),
			ActionEffect::Destructive,
			'publish_social',
			InputFields::describe( array( 'social_post_id' => InputFields::id() ) ),
			InputFields::describe( SocialPosts::get_fields() ),
			AuditGroup::Editorial,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the network refuses it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->posts->find( $input['social_post_id'], $context->actor );
		$new  = $this->posts->cancel( $post );
		$context->record_change( RecordChange::create( 'social_post', $post['id'], get_the_title( $post['article_id'] ), array( 'status' => $post['status'] ), array( 'status' => $new['status'] ) ) );
		return $this->posts->describe( $new );
	}
}
