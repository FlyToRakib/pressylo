<?php
/**
 * Adds an entry to a live blog.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Platform\Access\AccessScope;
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
 * Readers have it within seconds. The first entry starts the live blog.
 */
final class PublishLiveUpdate extends Action {

	/**
	 * What is needed.
	 *
	 * @param LiveBlogs            $live       The work.
	 * @param LiveBlogRepository   $live_blogs Live blogs.
	 * @param LiveUpdateRepository $updates    Their entries.
	 */
	public function __construct(
		private readonly LiveBlogs $live,
		private readonly LiveBlogRepository $live_blogs,
		private readonly LiveUpdateRepository $updates,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'live_blogs.publish_live_update',
			__( 'Publish a live entry', 'pressylo' ),
			__( 'Adds an entry to a live blog. The first one starts it.', 'pressylo' ),
			ActionEffect::Write,
			'manage_live_blogs',
			InputFields::describe( array( 'article_id' => InputFields::id() ) + LiveBlogs::get_input_fields(), array( 'article_id' ) ),
			InputFields::describe( LiveBlogs::get_fields() ),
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
	 * @throws ActionException When it is empty or the live blog has ended.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->live->find_article( $input['article_id'], $context->actor );
		$row  = $this->live_blogs->find_or_create( $post->ID );
		if ( LiveBlogStatus::Ended->value === $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This live blog has ended. Please start it again first.', 'pressylo' ), 409 );
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$id  = $this->updates->insert(
			LiveBlogs::read( $input ) + array(
				'article_id'        => $post->ID,
				'author_profile_id' => $this->live->get_profile_id( $context->actor ),
				'is_pinned'         => false,
				'published_at'      => $now,
			),
			$context->actor->user_id
		);
		$this->live->change(
			$post->ID,
			LiveBlogStatus::Live->value === $row['status'] ? array() : array(
				'status'     => LiveBlogStatus::Live->value,
				'started_at' => $now,
			)
		);
		$update = $this->live->describe( $this->updates->find( $id, AccessScope::everything() ) ?? array() );
		$context->record_change( RecordChange::create( 'live_update', $id, $post->post_title, array(), LiveBlogs::read( $input ) ) );
		$context->raise_event(
			'live_update_published',
			array(
				'article_id'     => $post->ID,
				'live_update_id' => $id,
				'is_key_moment'  => $update['is_key_moment'],
			)
		);
		return $update;
	}
}
