<?php
/**
 * Lets a live blog begin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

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
 * Also again, after it has ended.
 */
final class StartLiveBlog extends Action {

	/**
	 * What is needed.
	 *
	 * @param LiveBlogs          $live       The work.
	 * @param LiveBlogRepository $live_blogs Live blogs.
	 */
	public function __construct(
		private readonly LiveBlogs $live,
		private readonly LiveBlogRepository $live_blogs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'live_blogs.start_live_blog',
			__( 'Start a live blog', 'pressylo' ),
			__( 'Marks a live blog as live. Browsers of readers then look for new entries.', 'pressylo' ),
			ActionEffect::Write,
			'manage_live_blogs',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'article_id' => array( 'type' => 'integer' ),
					'status'     => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is no live blog.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post   = $this->live->find_article( $input['article_id'], $context->actor );
		$before = $this->live_blogs->find_or_create( $post->ID );
		$this->live->change(
			$post->ID,
			array(
				'status'     => LiveBlogStatus::Live->value,
				'started_at' => $before['started_at'] ?? gmdate( 'Y-m-d H:i:s' ),
				'ended_at'   => null,
			)
		);
		$context->record_change( RecordChange::create( 'live_blog', $post->ID, $post->post_title, array( 'status' => $before['status'] ), array( 'status' => LiveBlogStatus::Live->value ) ) );
		$context->raise_event( 'live_blog_started', array( 'article_id' => $post->ID ) );
		return array(
			'article_id' => $post->ID,
			'status'     => LiveBlogStatus::Live->value,
		);
	}
}
