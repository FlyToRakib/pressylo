<?php
/**
 * Shares a draft with somebody outside.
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
 * For example with a person who was interviewed. The address is shown only once.
 */
final class CreatePreviewLink extends Action {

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
			'articles.create_preview_link',
			__( 'Share a preview', 'pressylo' ),
			__( 'Makes a secret address by which anybody can read a draft for some days.', 'pressylo' ),
			ActionEffect::Write,
			'share_previews',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'days'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 30,
						'default' => 3,
					),
				),
				array( 'article_id' )
			),
			InputFields::describe(
				array(
					'url'        => array( 'type' => 'string' ),
					'expires_at' => array( 'type' => 'string' ),
				)
			),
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
	 * @throws ActionException When there is no such article, or it is under embargo.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post, $row ) = $this->articles->find_with( $input['article_id'], 'share_previews', $context->actor );
		if ( ArticleVisibility::is_under_embargo( $row ) ) {
			throw new ActionException( 'under_embargo', esc_html__( 'Nobody outside may read this article before its embargo ends.', 'pressylo' ), 409 );
		}
		$token = bin2hex( random_bytes( 32 ) );
		$ends  = gmdate( 'Y-m-d H:i:s', time() + $input['days'] * DAY_IN_SECONDS );
		$this->links->insert(
			array(
				'article_id' => $post->ID,
				'token_hash' => hash( 'sha256', $token ),
				'expires_at' => $ends,
				'revoked_at' => null,
			),
			$context->actor->user_id
		);
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array(), array( 'preview_until' => $ends ) ) );
		return array(
			'url'        => PreviewPage::get_url( $post->ID, $token ),
			'expires_at' => $ends,
		);
	}
}
