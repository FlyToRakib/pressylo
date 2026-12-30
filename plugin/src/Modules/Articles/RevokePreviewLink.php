<?php
/**
 * Ends a link to a draft.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At once.
 */
final class RevokePreviewLink extends Action {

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
			'articles.revoke_preview_link',
			__( 'End a preview link', 'pressylo' ),
			__( 'Ends a secret address to a draft.', 'pressylo' ),
			ActionEffect::Write,
			'share_previews',
			InputFields::describe(
				array(
					'article_id'      => InputFields::id(),
					'preview_link_id' => InputFields::id(),
				)
			),
			InputFields::describe( array( 'preview_link_id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such link.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post = $this->articles->find_with( $input['article_id'], 'share_previews', $context->actor )[0];
		if ( ! $this->links->revoke( $input['preview_link_id'], $post->ID ) ) {
			throw ActionException::not_found();
		}
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'preview_link' => 'open' ), array( 'preview_link' => 'ended' ) ) );
		return array( 'preview_link_id' => $input['preview_link_id'] );
	}
}
