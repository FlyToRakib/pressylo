<?php
/**
 * Lists the versions of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps them.
 */
final class ListRevisions extends Action {

	private const MOST = 100;

	/**
	 * What is needed.
	 *
	 * @param Articles $articles Finds and describes articles.
	 */
	public function __construct( private readonly Articles $articles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.list_revisions',
			__( 'Show versions', 'pressylo' ),
			__( 'Lists who has saved an article and when.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'id'          => array( 'type' => 'integer' ),
							'saved_at'    => array( 'type' => 'string' ),
							'author_name' => array( 'type' => 'string' ),
							'word_count'  => array( 'type' => 'integer' ),
							'is_autosave' => array( 'type' => 'boolean' ),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such article.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post     = $this->articles->find( $input['article_id'], $context->actor )[0];
		$versions = array_filter( wp_get_post_revisions( $post->ID, array( 'posts_per_page' => self::MOST ) ), static fn( mixed $version ): bool => $version instanceof WP_Post );
		cache_users( array_map( static fn( WP_Post $version ): int => (int) $version->post_author, array_values( $versions ) ) );
		// What somebody else has not saved yet is private.
		$versions = array_filter( $versions, static fn( WP_Post $version ): bool => ! wp_is_post_autosave( $version ) || (int) $version->post_author === $context->actor->user_id );
		return array(
			'items' => array_map(
				static fn( WP_Post $version ): array => array(
					'id'          => $version->ID,
					'saved_at'    => $version->post_modified_gmt,
					'author_name' => (string) get_the_author_meta( 'display_name', (int) $version->post_author ),
					'word_count'  => ArticleText::count_words( ArticleText::strip( $version->post_content ) ),
					'is_autosave' => (bool) wp_is_post_autosave( $version ),
				),
				array_values( $versions )
			),
		);
	}
}
