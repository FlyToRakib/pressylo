<?php
/**
 * Action: list posts in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first.
 */
final class ListSocialPosts extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialPosts          $posts  Describes them.
	 * @param SocialPostRepository $rows   All posts.
	 * @param ArticleAccess        $access Who sees which article.
	 */
	public function __construct(
		private readonly SocialPosts $posts,
		private readonly SocialPostRepository $rows,
		private readonly ArticleAccess $access,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.list_social_posts',
			__( 'Show posts in social networks', 'pressylo' ),
			__( 'Lists planned, sent and failed posts, also those of one article.', 'pressylo' ),
			ActionEffect::Read,
			'publish_social',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'article_id' => InputFields::id(),
							'account_id' => InputFields::id(),
							'network'    => array(
								'type'      => 'string',
								'maxLength' => 50,
							),
							'status'     => InputFields::choice( array_column( SocialPostStatus::cases(), 'value' ) ),
						),
						array( '-id' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( SocialPosts::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$page = $this->rows->list( $this->access->get_visible_scope( $context->actor ), ListQuery::from_input( $input ) );
		_prime_post_caches( array_values( array_unique( array_column( $page->rows, 'article_id' ) ) ), false, false );
		return $page->to_output( $this->posts->describe( ... ) );
	}
}
