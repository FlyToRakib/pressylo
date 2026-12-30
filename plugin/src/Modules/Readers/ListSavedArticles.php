<?php
/**
 * Action: list saved articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Twenty on a page.
 */
final class ListSavedArticles extends Action {

	private const PAGE_SIZE = 20;

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf    $shelf    What readers save and follow.
	 * @param PublicArticles $articles What the public may see.
	 */
	public function __construct(
		private readonly ReaderShelf $shelf,
		private readonly PublicArticles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.list_saved_articles',
			__( 'Show my saved articles', 'pressylo' ),
			__( 'Lists the articles that the person has saved, the last one first.', 'pressylo' ),
			ActionEffect::Read,
			'',
			InputFields::describe( array( 'page' => array( 'default' => 1 ) + InputFields::id() ), array() ),
			InputFields::describe(
				array(
					'articles' => InputFields::describe_list(
						array(
							'id'           => array( 'type' => 'integer' ),
							'headline'     => array( 'type' => 'string' ),
							'url'          => array( 'type' => 'string' ),
							'published_at' => array( 'type' => 'string' ),
						)
					),
					'has_more' => InputFields::flag(),
				)
			),
			is_interactive_only: true,
			is_about_own_account: true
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
		$found = $this->shelf->list_saved( $context->actor->user_id, $input['page'], self::PAGE_SIZE );
		return array(
			'articles' => array_map(
				static fn( array $article ): array => array(
					'id'           => $article['id'],
					'headline'     => wp_specialchars_decode( $article['headline'], ENT_QUOTES ),
					'url'          => $article['url'],
					'published_at' => $article['published_at'],
				),
				array_values( array_filter( array_map( $this->articles->describe( ... ), $found['ids'] ) ) )
			),
			'has_more' => $found['has_more'],
		);
	}
}
