<?php
/**
 * Lists the links to a draft.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only those that still work. The addresses themselves are not kept.
 */
final class ListPreviewLinks extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles              $articles Finds and describes articles.
	 * @param PreviewLinkRepository $links    All links.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly PreviewLinkRepository $links,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.list_preview_links',
			__( 'Show preview links', 'pressylo' ),
			__( 'Lists who has shared a draft and until when.', 'pressylo' ),
			ActionEffect::Read,
			'share_previews',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'id'              => array( 'type' => 'integer' ),
							'expires_at'      => array( 'type' => 'string' ),
							'created_at'      => array( 'type' => 'string' ),
							'created_by_name' => array( 'type' => 'string' ),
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
		$post = $this->articles->find_with( $input['article_id'], 'share_previews', $context->actor )[0];
		return array(
			'items' => array_map(
				static fn( array $link ): array => array(
					'id'              => $link['id'],
					'expires_at'      => $link['expires_at'],
					'created_at'      => $link['created_at'],
					'created_by_name' => (string) get_the_author_meta( 'display_name', $link['created_by'] ),
				),
				$this->links->get_for( $post->ID )
			),
		);
	}
}
