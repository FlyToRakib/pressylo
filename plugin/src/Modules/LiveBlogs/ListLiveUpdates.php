<?php
/**
 * Shows a live blog with its entries.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first.
 */
final class ListLiveUpdates extends Action {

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
			'live_blogs.list_live_updates',
			__( 'Show a live blog', 'pressylo' ),
			__( 'Shows state and entries of a live blog, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'manage_live_blogs',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'offset'     => InputFields::id( 0 ),
				),
				array( 'article_id' )
			),
			self::get_output_schema()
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
		$post = $this->live->find_article( $input['article_id'], $context->actor );
		$row  = $this->live_blogs->find_for_article( $post->ID );
		return array(
			'article_id' => $post->ID,
			'headline'   => $post->post_title,
			'url'        => (string) get_permalink( $post ),
			'is_public'  => 'publish' === $post->post_status,
			'status'     => $row['status'] ?? LiveBlogStatus::Upcoming->value,
			'started_at' => $row['started_at'] ?? null,
			'ended_at'   => $row['ended_at'] ?? null,
			'count'      => $this->updates->count_for_article( $post->ID ),
			'updates'    => array_map( $this->live->describe( ... ), $this->updates->find_newest( $post->ID, self::PORTION, $input['offset'] ) ),
		);
	}

	/**
	 * Entries at once.
	 */
	private const PORTION = 50;

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_output_schema(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$moment = array( 'type' => array( 'string', 'null' ) );
		return InputFields::describe(
			array(
				'article_id' => $number,
				'headline'   => $text,
				'url'        => $text,
				'is_public'  => array( 'type' => 'boolean' ),
				'status'     => InputFields::choice( array_column( LiveBlogStatus::cases(), 'value' ) ),
				'started_at' => $moment,
				'ended_at'   => $moment,
				'count'      => $number,
				'updates'    => InputFields::describe_list( LiveBlogs::get_fields() ),
			)
		);
	}
}
