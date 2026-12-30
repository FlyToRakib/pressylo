<?php
/**
 * Action: try a post again.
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
 * For one that has failed or was stopped.
 */
final class RetrySocialPost extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialPosts $posts Sends it.
	 */
	public function __construct( private readonly SocialPosts $posts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.retry_social_post',
			__( 'Try a post again', 'pressylo' ),
			__( 'Sends a failed post again. Look into the network first when it did not answer.', 'pressylo' ),
			ActionEffect::Write,
			'publish_social',
			InputFields::describe( array( 'social_post_id' => InputFields::id() ) ),
			InputFields::describe( SocialPosts::get_fields() ),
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
	 * @throws ActionException When it has not failed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->posts->find( $input['social_post_id'], $context->actor );
		$new  = $this->posts->retry( $post );
		$context->record_change( RecordChange::create( 'social_post', $post['id'], get_the_title( $post['article_id'] ), array( 'status' => $post['status'] ), array( 'status' => $new['status'] ) ) );
		return $this->posts->describe( $new );
	}
}
